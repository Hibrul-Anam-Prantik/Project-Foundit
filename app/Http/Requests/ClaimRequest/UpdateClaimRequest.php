<?php

namespace App\Http\Requests\ClaimRequest;

use App\Models\ClaimRequest;
use Illuminate\Foundation\Http\FormRequest;

class UpdateClaimRequest extends FormRequest
{
    public function authorize(): bool
    {
        $claim = $this->route('claim');

        return $claim instanceof ClaimRequest
            && ($this->user()?->can('update', $claim) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'proof_description' => ['required', 'string', 'min:15', 'max:2000'],
            'proof_file' => ['nullable', 'file', 'mimes:jpeg,png,jpg,webp,pdf', 'max:4096'],
            'remove_proof_file' => ['nullable', 'boolean'],
        ];
    }
}
