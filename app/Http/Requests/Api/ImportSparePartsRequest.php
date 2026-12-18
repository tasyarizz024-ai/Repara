<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class ImportSparePartsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->organization_id !== null
            && $this->user()->hasPermission('inventory.manage');
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ];
    }
}
