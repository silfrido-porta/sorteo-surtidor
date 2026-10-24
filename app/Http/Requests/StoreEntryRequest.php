<?php

namespace App\Http\Requests;

use App\Models\Entry;
use App\Support\Promotion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Con errores vuelve a la sección del formulario en la home. */
    protected function getRedirectUrl(): string
    {
        return route('home').'#participar';
    }

    /** Limpia lo que escribe la gente antes de validar: puntos, espacios, guiones. */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'full_name' => preg_replace('/\s+/', ' ', trim((string) $this->input('full_name'))),
            'document_number' => preg_replace('/\D/', '', (string) $this->input('document_number')),
            'phone' => preg_replace('/[^\d+]/', '', (string) $this->input('phone')),
            'email' => strtolower(trim((string) $this->input('email'))),
            'amount' => preg_replace('/\D/', '', (string) $this->input('amount')),
            'invoice_number_raw' => $this->input('invoice_number'),
            'invoice_number' => Entry::normalizeInvoiceNumber($this->input('invoice_number')) ?? 'invalido',
        ]);
    }

    public function rules(): array
    {
        $minAge = (int) config('sorteo.edad_minima', 18);
        $start = Promotion::starts()->toDateString();

        return [
            'full_name' => ['required', 'string', 'min:5', 'max:120', 'regex:/^[\pL\s\'.-]+$/u'],
            'document_number' => ['required', 'digits_between:5,9'],
            'birth_date' => ['required', 'date', 'before_or_equal:'.now()->subYears($minAge)->toDateString(), 'after:1900-01-01'],
            'phone' => ['required', 'regex:/^(\+?595|0)9\d{8}$/'],
            'email' => ['required', 'email:rfc', 'max:150'],
            'station_id' => ['required', 'integer', Rule::exists('stations', 'id')->where('active', true)],
            'invoice_number' => [
                'required',
                'regex:/^\d{3}-\d{3}-\d{7}$/',
                Rule::unique('entries', 'invoice_number')->where('station_id', (int) $this->input('station_id')),
            ],
            'invoice_date' => ['required', 'date', 'after_or_equal:'.$start, 'before_or_equal:today'],
            'amount' => ['required', 'integer', 'min:'.Promotion::minAmount(), 'max:100000000'],
            'receipt' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('sorteo.foto_max_kb')],
            'terms' => ['accepted'],
            // Trampa para bots: campo invisible que una persona nunca completa.
            'website' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'full_name.regex' => 'El nombre solo puede tener letras y espacios.',
            'document_number.digits_between' => 'Ingresá tu número de cédula sin puntos (entre 5 y 9 números).',
            'birth_date.before_or_equal' => 'Tenés que ser mayor de '.config('sorteo.edad_minima', 18).' años para participar.',
            'phone.regex' => 'Ingresá un celular de Paraguay, por ejemplo 0981 123 456.',
            'station_id.exists' => 'Elegí una estación de la lista.',
            'invoice_number.regex' => 'El número de factura tiene 13 números, con el formato 001-001-0000123.',
            'invoice_number.unique' => 'Esta factura ya fue registrada en el sorteo.',
            'invoice_date.after_or_equal' => 'La factura tiene que ser de la fecha de inicio de la promoción en adelante.',
            'invoice_date.before_or_equal' => 'La fecha de la factura no puede ser futura.',
            'amount.min' => 'La factura tiene que ser de '.Promotion::gs(Promotion::minAmount()).' o más.',
            'receipt.image' => 'Subí una foto de la factura (JPG, PNG o WEBP).',
            'receipt.mimes' => 'Subí una foto de la factura (JPG, PNG o WEBP).',
            'receipt.max' => 'La foto no puede pesar más de '.(int) (config('sorteo.foto_max_kb') / 1024).' MB.',
            'terms.accepted' => 'Para participar tenés que aceptar las bases y condiciones.',
            'website.prohibited' => 'No pudimos procesar tu participación.',
        ];
    }

    public function attributes(): array
    {
        return [
            'full_name' => 'nombre y apellido',
            'document_number' => 'cédula',
            'birth_date' => 'fecha de nacimiento',
            'phone' => 'celular',
            'email' => 'correo',
            'station_id' => 'estación',
            'invoice_number' => 'número de factura',
            'invoice_date' => 'fecha de la factura',
            'amount' => 'monto',
            'receipt' => 'foto de la factura',
        ];
    }
}
