<?php

namespace App\Http\Requests;

use App\Services\AttachmentService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'attachable_type' => ['required', Rule::in(array_keys(AttachmentService::TYPES))],
            'attachable_id' => ['required', 'integer'],
            'files' => ['required', 'array', 'max:10'],
            'files.*' => [
                'file',
                'max:5120',
                'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,csv,txt',
            ],
        ];
    }

    public function attributes(): array
    {
        return ['files' => 'dosya', 'files.*' => 'dosya'];
    }

    public function messages(): array
    {
        return [
            'files.required' => 'Lütfen en az bir dosya seçin.',
            'files.*.max' => 'Dosya en fazla 5 MB olabilir.',
            'files.*.mimes' => 'Desteklenen türler: resim, PDF, Word, Excel, CSV, TXT.',
            'files.*.uploaded' => 'Dosya yüklenemedi (en fazla 5 MB).',
        ];
    }
}
