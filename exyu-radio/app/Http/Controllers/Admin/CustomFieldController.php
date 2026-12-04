<?php

namespace App\Http\Controllers\Admin;

use App\Models\CustomField;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomFieldController extends CrudController
{
    protected string $model = CustomField::class;

    protected string $route = 'custom-fields';

    protected string $title = 'Prilagođena polja';

    protected string $singular = 'polje';

    protected ?string $orderBy = 'sort_order';

    protected string $orderDir = 'asc';

    public const ENTITIES = ['article' => 'Članci', 'page' => 'Stranice'];

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'entity', 'label' => 'Gde se polje koristi', 'type' => 'select', 'required' => true, 'options' => self::ENTITIES, 'rules' => ['required', Rule::in(array_keys(self::ENTITIES))], 'span' => ''],
            ['name' => 'type', 'label' => 'Tip polja', 'type' => 'select', 'required' => true, 'options' => CustomField::TYPES, 'rules' => ['required', Rule::in(array_keys(CustomField::TYPES))], 'span' => ''],
            ['name' => 'key', 'label' => 'Ključ (latinica, bez razmaka; koristi se u šablonima)', 'required' => true, 'rules' => ['required', 'regex:/^[a-z][a-z0-9_]{1,63}$/',
                Rule::unique('custom_fields')->where(fn ($q) => $q->where('entity', request('entity')))->ignore($item?->id)], 'span' => ''],
            ['name' => 'sort_order', 'label' => 'Redosled', 'type' => 'number', 'rules' => 'nullable|integer|min:0', 'default' => 0, 'span' => ''],
            ['name' => 'label', 'label' => 'Naziv polja (prikazuje se urednicima i posetiocima)', 'translatable' => true, 'required' => true, 'max' => 150],
            ['name' => 'options_text', 'label' => 'Opcije za tip „Izbor“ (jedna po redu)', 'type' => 'textarea', 'virtual' => true, 'rules' => 'nullable|string|max:5000',
                'value' => $item ? implode("\n", (array) $item->options) : ''],
            ['name' => 'is_translatable', 'label' => 'Posebna vrednost za svaki jezik', 'type' => 'checkbox'],
        ];
    }

    protected function columns(): array
    {
        return ['label' => 'Naziv', 'key' => 'Ključ', 'entity' => 'Za', 'type' => 'Tip', 'is_translatable' => 'Po jeziku'];
    }

    protected function column(Model $item, string $key): mixed
    {
        return match ($key) {
            'entity' => e(self::ENTITIES[$item->entity] ?? $item->entity),
            'type' => e(CustomField::TYPES[$item->type] ?? $item->type),
            default => parent::column($item, $key),
        };
    }

    protected function afterSave(Model $item, Request $request): void
    {
        $opts = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $request->input('options_text')))));
        $item->forceFill(['options' => $opts ?: null])->save();
    }
}
