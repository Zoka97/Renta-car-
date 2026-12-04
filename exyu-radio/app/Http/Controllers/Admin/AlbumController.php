<?php

namespace App\Http\Controllers\Admin;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Genre;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AlbumController extends CrudController
{
    protected string $model = Album::class;

    protected string $route = 'albums';

    protected string $title = 'Albumi';

    protected string $singular = 'album';

    protected array $searchable = ['title', 'label'];

    protected ?string $orderBy = 'release_year';

    protected ?array $slug = ['field' => 'slug', 'from' => 'title'];

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'title', 'label' => 'Naziv albuma', 'required' => true, 'rules' => 'required|string|max:191'],
            ['name' => 'artist_id', 'label' => 'Izvođač', 'type' => 'select', 'required' => true, 'options' => Artist::orderBy('name')->pluck('name', 'id')->all(), 'rules' => 'required|exists:artists,id', 'span' => ''],
            ['name' => 'genre_id', 'label' => 'Žanr', 'type' => 'select', 'options' => Genre::all()->mapWithKeys(fn ($g) => [$g->id => $g->t('name')])->all(), 'rules' => 'nullable|exists:genres,id', 'span' => ''],
            ['name' => 'release_year', 'label' => 'Godina izdanja', 'type' => 'number', 'rules' => 'nullable|integer|min:1900|max:2100', 'span' => ''],
            ['name' => 'label_id', 'label' => 'Izdavačka kuća (enciklopedija)', 'type' => 'select', 'options' => \App\Models\Label::orderBy('name')->pluck('name', 'id')->all(), 'rules' => 'nullable|exists:labels,id', 'span' => '',
                'help' => 'Izdavačke kuće se unose u Music Encyclopedia › Izdavačke kuće.'],
            ['name' => 'label', 'label' => 'Izdavačka kuća (slobodan tekst, ako nije u enciklopediji)', 'rules' => 'nullable|string|max:150', 'span' => ''],
            ['name' => 'catalog_no', 'label' => 'Kataloški broj', 'rules' => 'nullable|string|max:60', 'span' => ''],
            ['name' => 'format', 'label' => 'Format', 'type' => 'select', 'options' => ['LP' => 'LP (ploča)', 'EP' => 'EP', 'SP' => 'Singl (SP)', 'MC' => 'Kaseta (MC)', 'CD' => 'CD', 'Digital' => 'Digitalno'], 'rules' => 'nullable|in:LP,EP,SP,MC,CD,Digital', 'span' => ''],
            ['name' => 'slug', 'label' => 'URL (slug) – prazno = automatski', 'rules' => 'nullable|string|max:191'],
            ['name' => 'cover_media_id', 'label' => 'Omot', 'type' => 'media', 'rules' => 'nullable|exists:media,id'],
            ['name' => 'description', 'label' => 'Opis / priča o albumu', 'type' => 'richtext', 'translatable' => true, 'sanitize' => true, 'max' => 60000],
        ];
    }

    protected function columns(): array
    {
        return ['title' => 'Album', 'artist' => 'Izvođač', 'release_year' => 'Godina', 'tracks_count' => 'Pesama', 'completeness' => 'Kompletnost'];
    }

    /** 2.7.0: values an editor changes become "verified" – the AI encyclopedia editor never overwrites them. */
    protected function fillData(Model $item, array $data, Request $request): void
    {
        parent::fillData($item, $data, $request);
        if ($item->exists) {
            $changed = array_intersect(array_keys($item->getDirty()), ['release_year', 'label', 'label_id', 'format', 'catalog_no', 'description', 'genre_id']);
            $map = ['label_id' => 'label'];
            $item->verified_fields = array_values(array_unique(array_merge((array) $item->verified_fields, array_map(fn ($f) => $map[$f] ?? $f, $changed))));
        }
    }

    protected function query(Request $request): \Illuminate\Database\Eloquent\Builder
    {
        return parent::query($request)->with('artist')->withCount('tracks')
            ->when($request->query('artist'), fn ($q, $a) => $q->where('artist_id', $a));
    }

    protected function column(Model $item, string $key): mixed
    {
        return $key === 'artist' ? e($item->artist?->name) : parent::column($item, $key);
    }
}
