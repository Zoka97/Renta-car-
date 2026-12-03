<?php

namespace App\Http\Controllers\Admin;

use App\Models\Festival;
use App\Models\FestivalEdition;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FestivalEditionController extends CrudController
{
    protected string $model = FestivalEdition::class;

    protected string $route = 'festival-editions';

    protected string $title = 'Izdanja festivala';

    protected string $singular = 'izdanje';

    protected ?string $orderBy = 'year';

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'festival_id', 'label' => 'Festival', 'type' => 'select', 'required' => true, 'options' => Festival::orderBy('name')->pluck('name', 'id')->all(), 'rules' => 'required|exists:festivals,id', 'span' => '', 'default' => request('festival')],
            ['name' => 'year', 'label' => 'Godina', 'type' => 'number', 'required' => true,
                'rules' => ['required', 'integer', 'min:1900', 'max:2100', Rule::unique('festival_editions')->where('festival_id', request('festival_id'))->ignore($item?->id)], 'span' => ''],
            ['name' => 'starts_on', 'label' => 'Datum početka (za „Na današnji dan“)', 'type' => 'date', 'rules' => 'nullable|date', 'span' => ''],
            ['name' => 'venue', 'label' => 'Mesto održavanja (dvorana, scena)', 'rules' => 'nullable|string|max:150', 'span' => ''],
            ['name' => 'poster_media_id', 'label' => 'Plakat', 'type' => 'media', 'rules' => 'nullable|exists:media,id'],
            ['name' => 'notes', 'label' => 'Napomene', 'type' => 'textarea', 'translatable' => true, 'max' => 5000],
            ['type' => 'view', 'view' => 'admin.encyclopedia.edition-performances'],
        ];
    }

    protected function columns(): array
    {
        return ['festival' => 'Festival', 'year' => 'Godina', 'venue' => 'Mesto', 'performances_count' => 'Nastupa'];
    }

    protected function query(Request $request): Builder
    {
        return parent::query($request)->with('festival')->withCount('performances')->when($request->query('festival'), fn ($q, $f) => $q->where('festival_id', $f));
    }

    protected function filters(Request $request): array
    {
        return ['festival' => ['label' => 'Festival', 'options' => Festival::orderBy('name')->pluck('name', 'id')->all()]];
    }

    protected function column(Model $item, string $key): mixed
    {
        return $key === 'festival' ? e($item->festival?->name) : parent::column($item, $key);
    }
}
