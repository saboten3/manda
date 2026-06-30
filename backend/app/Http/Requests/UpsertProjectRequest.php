<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertProjectRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'industry_id' => ['required', 'integer', 'exists:industries,id'],
            'area_id' => ['required', 'integer', 'exists:areas,id'],
            'sales_amount' => ['required', 'integer', 'min:0'],
            'profit_amount' => ['required', 'integer', 'min:0'],
            'asking_price' => ['required', 'integer', 'min:0'],
            'employee_count' => ['required', 'integer', 'min:0'],
            'transfer_reason' => ['nullable', 'string'],
            'is_public' => ['required', 'boolean'],
            'status' => ['required', Rule::in(['draft', 'published', 'closed'])],
        ];
    }
}
