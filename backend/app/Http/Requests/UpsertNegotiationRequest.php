<?php

namespace App\Http\Requests;

use App\Models\Negotiation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertNegotiationRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'project_id' => ['required', 'integer', 'exists:ma_projects,id'],
            'inquiry_id' => ['nullable', 'integer', 'exists:inquiries,id'],
            'buyer_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'seller_company_id' => ['nullable', 'integer', 'exists:companies,id'],
            'staff_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'status' => ['required', Rule::in(Negotiation::STATUSES)],
            'note' => ['nullable', 'string', 'max:5000'],
            'last_contacted_at' => ['nullable', 'date'],
        ];
    }
}
