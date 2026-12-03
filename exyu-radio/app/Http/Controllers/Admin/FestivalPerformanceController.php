<?php

namespace App\Http\Controllers\Admin;

use App\Models\Artist;
use App\Models\FestivalEdition;
use App\Models\FestivalPerformance;
use App\Models\Track;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class FestivalPerformanceController extends CrudController
{
    protected string $model = FestivalPerformance::class;

    protected string $route = 'festival-performances';

    protected string $title = 'Nastupi na festivalima';

    protected string $singular = 'nastup';

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'festival_edition_id', 'label' => 'Izdanje festivala', 'type' => 'select', 'required' => true, 'options' => FestivalEdition::options(), 'rules' => 'required|exists:festival_editions,id', 'span' => '', 'default' => request('edition')],
            ['name' => 'artist_id', 'label' => 'Izvođač', 'type' => 'select', 'required' => true, 'options' => Artist::options(), 'rules' => 'required|exists:artists,id', 'span' => ''],
            ['name' => 'track_id', 'label' => 'Pesma iz arhive', 'type' => 'select', 'options' => Track::with('artist')->orderBy('title')->limit(5000)->get()->mapWithKeys(fn ($t) => [$t->id => $t->title.' – '.$t->artist?->name])->all(), 'rules' => 'nullable|exists:tracks,id', 'span' => ''],
            ['name' => 'song_title', 'label' => 'Naziv pesme (ako nije u arhivi)', 'rules' => 'nullable|string|max:200', 'span' => ''],
            ['name' => 'placement', 'label' => 'Plasman (1 = pobednik)', 'type' => 'number', 'rules' => 'nullable|integer|min:1|max:255', 'span' => ''],
            ['name' => 'award', 'label' => 'Nagrada', 'rules' => 'nullable|string|max:150', 'placeholder' => 'npr. Nagrada publike', 'span' => ''],
        ];
    }

    protected function columns(): array
    {
        return ['edition' => 'Festival', 'artist' => 'Izvođač', 'song' => 'Pesma', 'placement' => 'Plasman', 'award' => 'Nagrada'];
    }

    protected function query(Request $request): Builder
    {
        return parent::query($request)->with('edition.festival', 'artist', 'track')->when($request->query('edition'), fn ($q, $e) => $q->where('festival_edition_id', $e));
    }

    protected function filters(Request $request): array
    {
        return ['edition' => ['label' => 'Izdanje', 'options' => FestivalEdition::options()]];
    }

    protected function column(Model $item, string $key): mixed
    {
        return match ($key) {
            'edition' => e($item->edition?->label()), 'artist' => e($item->artist?->name), 'song' => e($item->songTitle()),
            default => parent::column($item, $key),
        };
    }

    protected function rules(?Model $item): array
    {
        return parent::rules($item) + ['track_id' => 'nullable|exists:tracks,id'];
    }
}
