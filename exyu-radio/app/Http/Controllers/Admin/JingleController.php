<?php

namespace App\Http\Controllers\Admin;

use App\Models\Jingle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class JingleController extends CrudController
{
    protected string $model = Jingle::class;

    protected string $route = 'jingles';

    protected string $title = 'Džinglovi i ID stanice';

    protected string $singular = 'džingl';

    protected array $searchable = ['name'];

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'name', 'label' => 'Naziv (npr. „ID – ExYu Radio, muzika naše mladosti“)', 'required' => true, 'rules' => 'required|string|max:150'],
            ['name' => 'type', 'label' => 'Vrsta', 'type' => 'select', 'required' => true, 'options' => Jingle::TYPES, 'rules' => 'required|in:'.implode(',', array_keys(Jingle::TYPES)), 'span' => ''],
            ['name' => 'duration', 'label' => 'Trajanje (sekunde)', 'type' => 'number', 'virtual' => true, 'rules' => 'nullable|integer|min:1|max:600', 'span' => '', 'value' => $item?->duration_seconds],
            ['name' => 'audio_path', 'label' => 'Audio fajl na streaming serveru (putanja)', 'rules' => 'nullable|required_without:external_id|string|max:500', 'span' => ''],
            ['name' => 'external_id', 'label' => 'ID u streaming / playout sistemu', 'rules' => 'nullable|string|max:120', 'span' => ''],
            ['name' => 'is_enabled', 'label' => 'Aktivan (generator ga koristi)', 'type' => 'checkbox', 'default' => true],
        ];
    }

    protected function fillData(Model $item, array $data, Request $request): void
    {
        parent::fillData($item, $data, $request);
        $item->duration_seconds = $request->input('duration') ?: null;
    }

    protected function columns(): array
    {
        return ['name' => 'Naziv', 'type' => 'Vrsta', 'file' => 'Audio fajl / ID', 'len' => 'Trajanje', 'is_enabled' => 'Aktivan'];
    }

    protected function column(Model $item, string $key): mixed
    {
        return match ($key) {
            'type' => e(__(Jingle::TYPES[$item->type] ?? $item->type)),
            'file' => '<code class="text-[11px]">'.e($item->audio_path ?: $item->external_id).'</code>',
            'len' => $item->duration_seconds ? e($item->duration_seconds.' s') : '—',
            default => parent::column($item, $key),
        };
    }
}
