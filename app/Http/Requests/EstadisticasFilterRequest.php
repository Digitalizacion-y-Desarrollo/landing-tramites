<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class EstadisticasFilterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'period' => ['nullable', Rule::in(['today', 'yesterday', '7d', '15d', '30d', 'month', 'previous_month', 'all', 'custom'])],
            'from' => ['required_if:period,custom', 'nullable', 'date_format:Y-m-d'],
            'to' => ['required_if:period,custom', 'nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'compare' => ['nullable', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if (($this->input('period') ?? '30d') !== 'custom' || $validator->errors()->isNotEmpty()) {
                return;
            }
            $today = Carbon::now('America/Mexico_City')->toDateString();
            if ($this->input('from') > $today || $this->input('to') > $today) {
                $validator->errors()->add('to', 'No se permiten fechas futuras.');
            }
        }];
    }
}
