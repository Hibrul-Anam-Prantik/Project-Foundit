<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;

class UpdateNotificationPreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'student';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email_on_match' => ['nullable', 'boolean'],
            'email_on_claim_update' => ['nullable', 'boolean'],
        ];
    }
}
