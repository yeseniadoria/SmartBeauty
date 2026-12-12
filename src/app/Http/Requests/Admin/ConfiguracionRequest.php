<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validación de los parámetros de configuración del sistema.
 * Cada parámetro se valida según su tipo (entero o booleano).
 */
class ConfiguracionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->esAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'BUSINESS_NAME'                => ['required', 'string', 'min:2', 'max:60'],
            'BUSINESS_LOGO'                => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'SLOT_GRANULARITY_MIN'         => ['required', 'integer', 'min:5', 'max:120'],
            'WAITLIST_OFFER_MINUTES'       => ['required', 'integer', 'min:1', 'max:1440'],
            'WAITLIST_MIN_LEAD_MINUTES'    => ['required', 'integer', 'min:0', 'max:1440'],
            'WAITLIST_ALLOW_REOFFER'       => ['required', 'in:true,false'],
            'CANCELLATION_LATE_THRESHOLD_HOURS' => ['required', 'integer', 'min:0', 'max:168'],
            'RETOUCH_ALERT_HORIZON_DAYS'   => ['required', 'integer', 'min:0', 'max:365'],
            'BUSINESS_DAYS_PER_WEEK'       => ['required', 'integer', 'min:1', 'max:7'],
        ];
    }

    public function attributes(): array
    {
        return [
            'BUSINESS_NAME'                => 'nombre del negocio',
            'BUSINESS_LOGO'                => 'logo del negocio',
            'SLOT_GRANULARITY_MIN'         => 'granularidad de slots',
            'WAITLIST_OFFER_MINUTES'       => 'vigencia de la oferta',
            'WAITLIST_MIN_LEAD_MINUTES'    => 'antelación mínima de oferta',
            'WAITLIST_ALLOW_REOFFER'       => 'reoferta automática',
            'CANCELLATION_LATE_THRESHOLD_HOURS' => 'umbral de cancelación tardía',
            'RETOUCH_ALERT_HORIZON_DAYS'   => 'horizonte de alerta de retoques',
            'BUSINESS_DAYS_PER_WEEK'       => 'días de atención por semana',
        ];
    }
}
