<?php

namespace App\Http\Controllers\Admin;

use App\Models\MusicFact;
use Illuminate\Database\Eloquent\Model;

class FactController extends CrudController
{
    protected string $model = MusicFact::class;

    protected string $route = 'facts';

    protected string $title = 'ExYu muzičke zanimljivosti';

    protected string $singular = 'zanimljivost';

    protected array $searchable = ['title', 'body'];

    protected ?string $orderBy = 'sort_order';

    protected string $orderDir = 'asc';

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'title', 'label' => 'Naslov', 'translatable' => true, 'required' => true, 'max' => 200],
            ['name' => 'body', 'label' => 'Tekst zanimljivosti', 'type' => 'textarea', 'rows' => 5, 'translatable' => true, 'required' => true, 'max' => 3000],
            ['name' => 'year', 'label' => 'Godina (opciono)', 'type' => 'number', 'rules' => 'nullable|integer|min:1900|max:2100', 'span' => ''],
            ['name' => 'sort_order', 'label' => 'Redosled', 'type' => 'number', 'rules' => 'nullable|integer|min:0', 'default' => 0, 'span' => ''],
            ['name' => 'source', 'label' => 'Izvor (knjiga, članak, URL…)', 'rules' => 'nullable|string|max:255'],
            ['name' => 'media_id', 'label' => 'Fotografija', 'type' => 'media', 'rules' => 'nullable|exists:media,id'],
            ['name' => 'is_active', 'label' => 'Prikazuj na sajtu', 'type' => 'checkbox', 'default' => true],
        ];
    }

    protected function columns(): array
    {
        return ['title' => 'Naslov', 'year' => 'Godina', 'is_active' => 'Aktivna', 'sort_order' => 'Redosled'];
    }
}
