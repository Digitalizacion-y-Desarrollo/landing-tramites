<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AnalyticsEventRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        abort_if(strlen($this->getContent()) > 2048, 413);

        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'event_uuid' => ['required', 'uuid'],
            'session_token' => ['required', 'uuid'],
            'event_type' => ['required', Rule::in(['page_view', 'catalog_view', 'tramite_view', 'tramite_copy', 'tramite_print', 'engagement_time'])],
            'tramite_id' => ['nullable', 'string', 'max:100'],
            'seconds' => ['required_if:event_type,engagement_time', 'nullable', 'integer', 'min:1', 'max:120'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $isTramiteEvent = str_starts_with($this->string('event_type')->toString(), 'tramite_');
            $catalogo = require resource_path('data/connacionales.php');
            $validIds = collect($catalogo['servicios'])->where('activo', true)->pluck('id');

            if ($isTramiteEvent && ! $validIds->contains($this->input('tramite_id'))) {
                $validator->errors()->add('tramite_id', 'El trámite indicado no existe.');
            }

            if (! $isTramiteEvent && $this->filled('tramite_id')) {
                $validator->errors()->add('tramite_id', 'Este evento no admite un trámite.');
            }
        }];
    }
}
