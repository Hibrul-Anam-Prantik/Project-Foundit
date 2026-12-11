<?php

namespace App\Http\Requests\BountyPledge;

use App\Models\BountyPledge;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class StoreBountyPledgeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', BountyPledge::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $lostReportRules = ['required', 'integer'];
        if (Schema::hasTable('lost_reports')) {
            $lostReportRules[] = Rule::exists('lost_reports', 'id')->where(
                fn ($query) => $query->where('user_id', $this->user()->id)
            );
        }

        return [
            'lost_report_id' => $lostReportRules,
            'amount' => ['required', 'numeric', 'min:50', 'max:100000'],
            'message' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lost_report_id.exists' => 'You can only pledge a reward for your own active lost report.',
            'amount.min' => 'Minimum reward pledge is BDT 50.',
        ];
    }
}
