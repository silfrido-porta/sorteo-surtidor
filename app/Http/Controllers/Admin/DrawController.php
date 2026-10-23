<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Draw;
use App\Models\Entry;
use App\Services\DrawService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DrawController extends Controller
{
    public function index(): View
    {
        return view('admin.draws.index', [
            'current' => Draw::where('status', Draw::VALID)->with(['winners.entry.station', 'substitutes.entry.station', 'performer'])->first(),
            'history' => Draw::with('performer')->latest('id')->get(),
            'approved' => Entry::approved()->count(),
            'pending' => Entry::where('status', Entry::PENDING)->count(),
        ]);
    }

    /** Pide la contraseña otra vez y la palabra SORTEAR: no se puede sortear por un clic accidental. */
    public function store(Request $request, DrawService $service): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'string'],
            'confirm' => ['required', 'in:SORTEAR'],
        ], [
            'confirm.in' => 'Escribí SORTEAR en mayúsculas para confirmar.',
            'password.required' => 'Ingresá tu contraseña para confirmar.',
        ]);

        if (! Hash::check($request->password, $request->user()->password)) {
            return back()->withErrors(['password' => 'La contraseña no es correcta.']);
        }

        try {
            $draw = $service->perform($request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.draws.show', $draw)->with('success', 'Sorteo realizado. Revisá el acta antes de publicar a los ganadores.');
    }

    public function show(Draw $draw): View
    {
        $draw->load(['winners.entry.station', 'substitutes.entry.station', 'performer']);

        return view('admin.draws.show', ['draw' => $draw]);
    }

    /** Acta imprimible (Imprimir → Guardar como PDF). */
    public function certificate(Draw $draw): View
    {
        $draw->load(['winners.entry.station', 'substitutes.entry.station', 'performer']);

        return view('admin.draws.certificate', ['draw' => $draw]);
    }

    /** Padrón congelado del sorteo, para el escribano o una auditoría. */
    public function pool(Draw $draw): StreamedResponse
    {
        $ids = $draw->pool_ids;

        return response()->streamDownload(function () use ($ids) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['ID', 'Código', 'Cédula', 'Estación', 'N° de factura', 'Monto (Gs.)'], ';');
            foreach (array_chunk($ids, 500) as $chunk) {
                $entries = Entry::with('station')->whereIn('id', $chunk)->orderBy('id')->get();
                foreach ($entries as $e) {
                    fputcsv($out, [$e->id, $e->code, $e->document_number, $e->station->name, $e->invoice_number, $e->amount], ';');
                }
            }
            fclose($out);
        }, 'padron-'.$draw->code.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function publish(Draw $draw): RedirectResponse
    {
        abort_unless($draw->isValid(), 422);
        $draw->update(['published' => ! $draw->published]);
        ActivityLog::record($draw->published ? 'draw_published' : 'draw_unpublished', $draw);

        return back()->with('success', $draw->published ? 'Ganadores publicados en el sitio.' : 'Ganadores ocultados del sitio.');
    }

    public function void(Request $request, Draw $draw, DrawService $service): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']], [
            'reason.required' => 'Indicá el motivo de la anulación.',
        ]);

        try {
            $service->void($draw, $data['reason']);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.draws.index')->with('success', 'Sorteo anulado. Queda registrado en el historial.');
    }
}
