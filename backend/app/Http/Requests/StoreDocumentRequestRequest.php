<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDocumentRequestRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'project_id' => ['required', 'integer', 'exists:ma_projects,id'],
            'project_document_id' => ['nullable', 'integer', 'exists:project_documents,id'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'company_name' => ['nullable', 'string', 'max:200'],
            'message' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
