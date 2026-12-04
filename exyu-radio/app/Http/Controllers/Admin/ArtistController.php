<?php

namespace App\Http\Controllers\Admin;

use App\Models\Artist;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ArtistController extends CrudController
{
    protected string $model = Artist::class;

    protected string $route = 'artists';

    protected string $title = 'Izvođači';

    protected string $singular = 'izvođač';

    protected array $searchable = ['name', 'country', 'city'];

    protected ?string $orderBy = 'name';

    protected string $orderDir = 'asc';

    protected ?array $slug = ['field' => 'slug', 'from' => 'name'];

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'name', 'label' => 'Ime izvođača / grupe', 'required' => true, 'rules' => 'required|string|max:191'],
            ['name' => 'slug', 'label' => 'URL (slug) – prazno = automatski', 'rules' => 'nullable|string|max:191'],
            ['name' => 'kind', 'label' => 'Vrsta', 'type' => 'select', 'required' => true, 'options' => ['band' => 'Grupa / bend', 'solo' => 'Solo izvođač / muzičar'], 'rules' => 'required|in:band,solo', 'default' => 'band', 'span' => ''],
            ['name' => 'origin_place_id', 'label' => 'Mesto nastanka (muzička mapa)', 'type' => 'select', 'options' => \App\Models\Place::options(), 'rules' => 'nullable|exists:places,id', 'span' => '',
                'help' => 'Mesta sa koordinatama se unose u Music Encyclopedia › Mesta.'],
            ['name' => 'country', 'label' => 'Država', 'rules' => 'nullable|string|max:100', 'span' => ''],
            ['name' => 'city', 'label' => 'Grad', 'rules' => 'nullable|string|max:100', 'span' => ''],
            ['name' => 'active_from', 'label' => 'Aktivni od (godina)', 'type' => 'number', 'rules' => 'nullable|integer|min:1900|max:2100', 'span' => ''],
            ['name' => 'active_to', 'label' => 'Aktivni do (prazno = i dalje)', 'type' => 'number', 'rules' => 'nullable|integer|min:1900|max:2100', 'span' => ''],
            ['type' => 'heading', 'label' => 'Lični podaci (solo izvođači i muzičari)'],
            ['name' => 'roles', 'type' => 'view', 'view' => 'admin.artists._roles', 'virtual' => true],
            ['name' => 'birth_year', 'label' => 'Godina rođenja', 'type' => 'number', 'rules' => 'nullable|integer|min:1850|max:2100', 'span' => ''],
            ['name' => 'birth_date', 'label' => 'Datum rođenja (samo ako je potvrđen)', 'type' => 'date', 'rules' => 'nullable|date|before_or_equal:today', 'span' => ''],
            ['name' => 'birth_place', 'label' => 'Mesto rođenja', 'rules' => 'nullable|string|max:150', 'span' => ''],
            ['name' => 'death_year', 'label' => 'Godina smrti', 'type' => 'number', 'rules' => 'nullable|integer|min:1850|max:2100', 'span' => ''],
            ['name' => 'death_date', 'label' => 'Datum smrti (samo ako je potvrđen)', 'type' => 'date', 'rules' => 'nullable|date|before_or_equal:today', 'span' => ''],
            ['name' => 'website', 'label' => 'Zvanični sajt', 'type' => 'url', 'rules' => 'nullable|url:http,https|max:255'],
            ['name' => 'aliases', 'label' => 'Alternativni nazivi (jedan po redu)', 'type' => 'textarea', 'rows' => 3, 'rules' => 'nullable|string|max:2000',
                'help' => 'Skraćenice i varijante koje slušaoci pišu (npr. „EKV“, „Riblja“, ćirilica). Koristi se za prepoznavanje muzičkih želja.'],
            ['name' => 'image_media_id', 'label' => 'Fotografija', 'type' => 'media', 'rules' => 'nullable|exists:media,id'],
            ['name' => 'bio', 'label' => 'Biografija', 'type' => 'richtext', 'translatable' => true, 'sanitize' => true, 'max' => 60000],
            ['name' => 'awards', 'label' => 'Nagrade (jedna po redu)', 'type' => 'textarea', 'rows' => 4, 'translatable' => true, 'max' => 5000],
            ['name' => 'trivia', 'label' => 'Zanimljivosti (jedna po redu, samo proverene)', 'type' => 'textarea', 'rows' => 4, 'translatable' => true, 'max' => 5000],
        ];
    }

    protected function columns(): array
    {
        return ['name' => 'Izvođač', 'country' => 'Država', 'completeness' => 'Kompletnost', 'albums_count' => 'Albuma', 'tracks_count' => 'Pesama', 'link' => 'Na sajtu'];
    }

    protected function query(Request $request): \Illuminate\Database\Eloquent\Builder
    {
        return parent::query($request)->withCount('albums', 'tracks');
    }

    protected function column(Model $item, string $key): mixed
    {
        if ($key === 'completeness') {
            return $item->completeness.'%';
        }

        return $key === 'link' ? '<a class="text-accent" target="_blank" href="'.e($item->url()).'">otvori ↗</a>' : parent::column($item, $key);
    }

    /** 2.7.0: roles from checkboxes; values an editor changes become "verified" – the AI never overwrites them. */
    protected function fillData(Model $item, array $data, Request $request): void
    {
        parent::fillData($item, $data, $request);
        $roles = array_values(array_intersect((array) $request->input('roles', []), array_keys(Artist::ROLES)));
        $item->roles = $roles ? implode(',', $roles) : null;
        if ($item->exists) {
            $changed = array_intersect(array_keys($item->getDirty()), ['bio', 'country', 'city', 'origin_place_id', 'active_from', 'active_to', 'birth_year', 'birth_date', 'birth_place', 'death_year', 'death_date', 'roles', 'website', 'awards', 'trivia', 'aliases', 'kind']);
            $item->verified_fields = array_values(array_unique(array_merge((array) $item->verified_fields, $changed)));
        }
    }

    protected function beforeDelete(Model $item): ?string
    {
        return $item->tracks()->exists() ? 'Izvođač ima pesme u arhivi. Prvo obrišite ili premestite pesme.' : null;
    }
}
