<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Entry;
use App\Models\Station;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EntryController extends Controller
{
    public function index(Request $request): View
    {
        $entries = $this->filtered($request)
            ->with('station')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.entries.index', [
            'entries' => $entries,
            'stations' => Station::orderBy('name')->get(),
            'filters' => $request->only(['q', 'station', 'status', 'from', 'to']),
        ]);
    }

    public function show(Entry $entry): View
    {
        $entry->load(['station', 'reviewer']);

        // Siguiente participación pendiente, para revisar una tras otra.
        $next = Entry::where('status', Entry::PENDING)->whereKeyNot($entry->id)->orderBy('id')->value('code');

        return view('admin.entries.show', [
            'entry' => $entry,
            'samePhoto' => $entry->samePhotoEntries(),
            'sameInvoice' => $entry->sameInvoiceOtherStations(),
            'sameDocumentCount' => Entry::where('document_number', $entry->document_number)->count(),
            'next' => $next,
        ]);
    }

    public function approve(Entry $entry): RedirectResponse
    {
        $entry->forceFill([
            'status' => Entry::APPROVED,
            'rejection_reason' => null,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ])->save();
        ActivityLog::record('entry_approved', $entry, ['codigo' => $entry->code]);

        return $this->afterReview($entry, 'Participación aprobada.');
    }

    public function reject(Request $request, Entry $entry): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']], [
            'reason.required' => 'Indicá el motivo del rechazo.',
        ]);

        $entry->forceFill([
            'status' => Entry::REJECTED,
            'rejection_reason' => $data['reason'],
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ])->save();
        ActivityLog::record('entry_rejected', $entry, ['codigo' => $entry->code, 'motivo' => $data['reason']]);

        return $this->afterReview($entry, 'Participación rechazada.');
    }

    public function reset(Entry $entry): RedirectResponse
    {
        $entry->forceFill(['status' => Entry::PENDING, 'rejection_reason' => null, 'reviewed_by' => null, 'reviewed_at' => null])->save();
        ActivityLog::record('entry_reset', $entry, ['codigo' => $entry->code]);

        return back()->with('success', 'La participación volvió a pendiente.');
    }

    /** Muestra la foto solo a usuarios con sesión iniciada. Nunca es pública. */
    public function receipt(Entry $entry)
    {
        abort_unless(Storage::disk('local')->exists($entry->receipt_path), 404);

        return Storage::disk('local')->response($entry->receipt_path, $entry->code.'.jpg', [
            'Cache-Control' => 'private, no-store',
            'Content-Type' => 'image/jpeg',
        ]);
    }

    /** CSV para Excel (separado por punto y coma, con BOM para que respete los acentos). */
    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($request)->with('station')->orderBy('id');
        ActivityLog::record('export', null, ['filtros' => $request->only(['q', 'station', 'status', 'from', 'to'])]);

        $filename = 'participaciones-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Código', 'Fecha de carga', 'Nombre', 'Cédula', 'Fecha de nacimiento', 'Celular', 'Correo', 'Estación', 'N° de factura', 'Fecha de factura', 'Monto (Gs.)', 'Estado', 'Motivo de rechazo'], ';');

            $query->chunk(500, function ($entries) use ($out) {
                foreach ($entries as $e) {
                    fputcsv($out, [
                        $e->code,
                        $e->created_at->format('d/m/Y H:i'),
                        $this->safeCell($e->full_name),
                        $e->document_number,
                        $e->birth_date->format('d/m/Y'),
                        $e->phone,
                        $this->safeCell($e->email),
                        $this->safeCell($e->station->name),
                        $e->invoice_number,
                        $e->invoice_date->format('d/m/Y'),
                        $e->amount,
                        $e->statusLabel(),
                        $this->safeCell((string) $e->rejection_reason),
                    ], ';');
                }
            });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filtered(Request $request): Builder
    {
        $request->validate([
            'status' => ['nullable', Rule::in(array_keys(Entry::STATUSES))],
            'station' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        return Entry::query()
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('station'), fn ($q) => $q->where('station_id', $request->integer('station')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->to))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = trim($request->q);
                $digits = preg_replace('/\D/', '', $term);
                $q->where(function ($q) use ($term, $digits) {
                    $q->where('full_name', 'like', '%'.$term.'%')
                        ->orWhere('code', strtoupper($term))
                        ->orWhere('email', 'like', '%'.strtolower($term).'%');
                    if ($digits !== '') {
                        $q->orWhere('document_number', $digits);
                        if ($invoice = Entry::normalizeInvoiceNumber($digits)) {
                            $q->orWhere('invoice_number', $invoice);
                        } else {
                            $q->orWhere('invoice_number', 'like', '%'.$digits);
                        }
                    }
                });
            });
    }

    private function afterReview(Entry $entry, string $message): RedirectResponse
    {
        $next = Entry::where('status', Entry::PENDING)->where('id', '>', $entry->id)->orderBy('id')->value('code')
            ?? Entry::where('status', Entry::PENDING)->orderBy('id')->value('code');

        if (request()->boolean('next') && $next) {
            return redirect()->route('admin.entries.show', $next)->with('success', $message.' Siguiente pendiente:');
        }

        return redirect()->route('admin.entries.show', $entry)->with('success', $message);
    }

    /** Evita que Excel ejecute fórmulas escritas en los campos (=, +, -, @). */
    private function safeCell(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
