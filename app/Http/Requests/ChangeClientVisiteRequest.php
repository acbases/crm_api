<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChangeClientVisiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'idclient' => ['required', 'integer', 'min:1', 'exists:client,id'],
            // utilisateur qui fait la modification (tracé dans historique_modification)
            'matricule_modif' => ['required', 'string', 'exists:users,matricule'],
        ];
    }
}
