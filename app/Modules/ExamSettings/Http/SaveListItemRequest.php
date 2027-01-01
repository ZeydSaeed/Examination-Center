<?php

namespace App\Modules\ExamSettings\Http;

use App\Modules\ExamSettings\Domain\SettingList;
use App\Modules\ExamSettings\Models\ListItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveListItemRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $list = $this->route('list');
        $item = $this->route('item');

        return [
            'name' => [
                'required', 'string', 'max:150',
                Rule::unique(ListItem::class, 'name')
                    ->where('list', $list instanceof SettingList ? $list->value : '')
                    ->ignore($item instanceof ListItem ? $item->id : null),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => __('Name')];
    }
}
