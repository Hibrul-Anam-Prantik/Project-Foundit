<?php

namespace App\Http\Requests\FoundItem;

use App\Models\FoundItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class UpdateFoundItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $foundItem = $this->route('found_item');

        return $foundItem instanceof FoundItem
            && ($this->user()?->can('update', $foundItem) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $validCategories = array_keys(FoundItem::availableCategories());
        $validConditions = array_keys(FoundItem::CONDITIONS);
        $validStatuses = array_keys(FoundItem::MANAGEABLE_STATUSES);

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
            'status' => ['required', 'string', Rule::in($validStatuses)],
            'lost_report_id' => $lostReportRules,
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:4096'],
            'remove_photo' => ['nullable', 'boolean'],
        ];
    }
}
