<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProjectIndexRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'keyword' => ['nullable', 'string', 'max:100'],
            'industry_id' => ['nullable', 'integer', 'exists:industries,id'],
            'area_id' => ['nullable', 'integer', 'exists:areas,id'],
            'sales_min' => ['nullable', 'integer', 'min:0'],
            'sales_max' => ['nullable', 'integer', 'min:0', 'gte:sales_min'],
            'price_min' => ['nullable', 'integer', 'min:0'],
            'price_max' => ['nullable', 'integer', 'min:0', 'gte:price_min'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }
}
