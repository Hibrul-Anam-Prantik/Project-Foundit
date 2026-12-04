<?php

namespace App\Http\Requests\ClaimRequest;

use App\Models\ClaimRequest;
use Illuminate\Foundation\Http\FormRequest;

class StoreClaimRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', ClaimRequest::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'found_item_id' => ['required', 'integer', 'exists:found_items,id'],
            'proof_description' => ['required', 'string', 'min:15', 'max:2000'],
            'proof_file' => ['nullable', 'file', 'mimes:jpeg,png,jpg,webp,pdf', 'max:4096'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'proof_description.min' => 'Please provide at least 15 characters describing your proof of ownership.',
            'proof_file.max' => 'Supporting proof file must not exceed 4 MB.',
        ];
    }
}
