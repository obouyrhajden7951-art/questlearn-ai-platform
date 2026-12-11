<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\DecisionAdmin;

class StoreDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'idNotification' => 'required|integer|exists:notification_admin,idNotification',
            'typeDecision' => 'required|in:' . DecisionAdmin::TYPE_NOUVELLE_TENTATIVE . ',' . DecisionAdmin::TYPE_DEBLOCAGE,
            'justification' => 'required|string|min:5',
        ];
    }
}
