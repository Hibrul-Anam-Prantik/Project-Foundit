<?php

namespace App\Http\Requests\FoundItem;

use App\Models\FoundItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class StoreFoundItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', FoundItem::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $validCategories = array_keys(FoundItem::availableCategories());
        $validConditions = array_keys(FoundItem::CONDITIONS);

        $lostReportRules = ['nullable', 'integer'];
        if (Schema::hasTable('lost_reports')) {
            $lostReportRules[] = Rule::exists('lost_reports', 'id');
        }

        return [
            'item_name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:80', Rule::in($validCategories)],
            'item_condition' => ['required', 'string', 'max:80', Rule::in($validConditions)],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'found_date' => ['required', 'date', 'before_or_equal:today'],
            'location' => ['required', 'string', 'max:255'],
            'lost_report_id' => $lostReportRules,
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:4096'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'found_date.before_or_equal' => 'The found date cannot be in the future.',
            'photo.max' => 'Uploaded photo must not exceed 4 MB.',
        ];
    }
}
