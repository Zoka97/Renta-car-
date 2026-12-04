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
            ['name' => 'website', 'label' => 'Zvanični sajt', 'type' => 'url', 'rules' => 'nullable|url:http,https|max:255'],
            ['name' => 'aliases', 'label' => 'Alternativni nazivi (jedan po redu)', 'type' => 'textarea', 'rows' => 3, 'rules' => 'nullable|string|max:2000',
                'help' => 'Skraćenice i varijante koje slušaoci pišu (npr. „EKV“, „Riblja“, ćirilica). Koristi se za prepoznavanje muzičkih želja.'],
            ['name' => 'image_media_id', 'label' => 'Fotografija', 'type' => 'media', 'rules' => 'nullable|exists:media,id'],
            ['name' => 'bio', 'label' => 'Biografija', 'type' => 'richtext', 'translatable' => true, 'sanitize' => true, 'max' => 60000],
        ];
    }

    protected function columns(): array
    {
        return ['name' => 'Izvođač', 'country' => 'Država', 'albums_count' => 'Albuma', 'tracks_count' => 'Pesama', 'link' => 'Na sajtu'];
    }

    protected function query(Request $request): \Illuminate\Database\Eloquent\Builder
    {
        return parent::query($request)->withCount('albums', 'tracks');
    }

    protected function column(Model $item, string $key): mixed
    {
        return $key === 'link' ? '<a class="text-accent" target="_blank" href="'.e($item->url()).'">otvori ↗</a>' : parent::column($item, $key);
    }

    protected function beforeDelete(Model $item): ?string
    {
        return $item->tracks()->exists() ? 'Izvođač ima pesme u arhivi. Prvo obrišite ili premestite pesme.' : null;
    }
}
