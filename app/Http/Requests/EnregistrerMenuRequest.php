<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EnregistrerMenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:5000'],
            'recettes' => ['nullable', 'array'],
            'recettes.*' => ['integer', 'distinct', 'exists:Recettes,idrecette'],
        ];
    }
}
