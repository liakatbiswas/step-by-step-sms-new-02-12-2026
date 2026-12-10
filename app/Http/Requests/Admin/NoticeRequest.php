<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class NoticeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Authorization is enforced by the route middleware.
    }

    public function rules(): array
    {
        return [
            'title_en' => ['required', 'string', 'max:200'],
            'title_bn' => ['nullable', 'string', 'max:200'],
            'body_en' => ['required', 'string', 'max:5000'],
            'body_bn' => ['nullable', 'string', 'max:5000'],
            'category_en' => ['nullable', 'string', 'max:80'],
            'category_bn' => ['nullable', 'string', 'max:80'],
            'pdf' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'remove_pdf' => ['nullable', 'boolean'],
            'published_date' => ['required', 'date_format:Y-m-d'],
            'is_published' => ['nullable', 'boolean'],
        ];
    }
}
