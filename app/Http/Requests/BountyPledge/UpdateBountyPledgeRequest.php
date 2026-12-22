<?php

namespace App\Http\Requests\BountyPledge;

use App\Models\BountyPledge;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBountyPledgeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $pledge = $this->route('bounty');

        return $pledge instanceof BountyPledge
            && ($this->user()?->can('update', $pledge) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:50', 'max:100000'],
            'message' => ['nullable', 'string', 'max:500'],
            'status' => ['required', 'string', Rule::in(array_keys(BountyPledge::STATUSES))],
        ];
    }
}
