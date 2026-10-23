<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEntryRequest;
use App\Mail\EntryRegistered;
use App\Models\Entry;
use App\Models\Station;
use App\Services\ReceiptImageProcessor;
use App\Support\Promotion;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class EntryController extends Controller
{
    public function create(): View
    {
        return view('public.participate', [
            'stations' => Station::active()->orderBy('name')->get(),
            'status' => Promotion::status(),
        ]);
    }

    public function store(StoreEntryRequest $request, ReceiptImageProcessor $images): RedirectResponse
    {
        $data = $request->validated();

        try {
            $receipt = $images->store($request->file('receipt'));
        } catch (RuntimeException) {
            return back()->withInput()->withErrors(['receipt' => 'No pudimos leer la foto. Probá con otra foto de la factura.']);
        }

        try {
            $entry = Entry::create([
                'code' => Entry::newCode(),
                'full_name' => Str::upper($data['full_name']),
                'document_number' => $data['document_number'],
                'birth_date' => $data['birth_date'],
                'phone' => $data['phone'],
                'email' => $data['email'],
                'station_id' => $data['station_id'],
                'invoice_number' => $data['invoice_number'],
                'invoice_date' => $data['invoice_date'],
                'amount' => $data['amount'],
                'receipt_path' => $receipt['path'],
                'receipt_hash' => $receipt['hash'],
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
                'terms_accepted_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            // Dos envíos de la misma factura al mismo tiempo: la base de datos frena el segundo.
            Storage::disk('local')->delete($receipt['path']);

            return back()->withInput()->withErrors(['invoice_number' => 'Esta factura ya fue registrada en el sorteo.']);
        }

        try {
            Mail::to($entry->email)->queue(new EntryRegistered($entry));
        } catch (\Throwable $e) {
            // Si el correo falla, la participación igual queda guardada.
            Log::warning('No se pudo encolar el email de confirmación', ['entry' => $entry->code, 'error' => $e->getMessage()]);
        }

        return redirect()->route('thanks')->with('entry_code', $entry->code);
    }

    public function thanks(): View|RedirectResponse
    {
        $code = session('entry_code');
        if (! $code) {
            return redirect()->route('participate');
        }

        $entry = Entry::with('station')->where('code', $code)->firstOrFail();

        return view('public.thanks', ['entry' => $entry]);
    }
}
