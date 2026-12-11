<?php

namespace App\Http\Requests\Admin\Agent;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Validation de la demande à l'Agent IA administrateur.
 *
 * Seuls message, cours_id et history sont acceptés : tout autre champ
 * (group_id, outils, permissions…) est rejeté avant tout traitement.
 */
class RunAgentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'regex:/\S/', 'max:4000'],
            'cours_id' => ['required', 'integer', 'exists:cours,idCours'],
            'history' => ['sometimes', 'array', 'max:20'],
            'history.*' => ['array'],
            'history.*.role' => ['required', 'string', 'in:user,assistant'],
            'history.*.content' => ['required', 'string', 'max:4000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $allowed = ['message', 'cours_id', 'history'];

            foreach (array_keys($this->all()) as $key) {
                if (! in_array($key, $allowed, true)) {
                    $validator->errors()->add($key, 'Ce champ n\'est pas autorisé pour l\'agent IA.');
                }
            }

            $history = $this->input('history');
            if (is_array($history)) {
                foreach ($history as $index => $entry) {
                    if (! is_array($entry)) {
                        continue;
                    }
                    foreach (array_keys($entry) as $key) {
                        if (! in_array($key, ['role', 'content'], true)) {
                            $validator->errors()->add("history.{$index}.{$key}", 'Ce champ de l\'historique n\'est pas autorisé.');
                        }
                    }
                }
            }
        });
    }
}
