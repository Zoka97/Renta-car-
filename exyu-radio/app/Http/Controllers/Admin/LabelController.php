<?php

namespace App\Http\Controllers\Admin;

use App\Models\Label;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class LabelController extends CrudController
{
    protected string $model = Label::class;

    protected string $route = 'labels';

    protected string $title = 'Izdavačke kuće';

    protected string $singular = 'izdavačka kuća';

    protected array $searchable = ['name', 'city', 'country'];

    protected ?string $orderBy = 'name';

    protected string $orderDir = 'asc';

    protected ?array $slug = ['field' => 'slug', 'from' => 'name'];

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'name', 'label' => 'Naziv', 'required' => true, 'rules' => 'required|string|max:150'],
            ['name' => 'slug', 'label' => 'URL (slug) – prazno = automatski', 'rules' => 'nullable|string|max:170'],
            ['name' => 'city', 'label' => 'Grad (sedište)', 'rules' => 'nullable|string|max:80', 'span' => ''],
            ['name' => 'country', 'label' => 'Država', 'rules' => 'nullable|string|max:80', 'span' => ''],
            ['name' => 'founded_year', 'label' => 'Osnovana (godina)', 'type' => 'number', 'rules' => 'nullable|integer|min:1850|max:2100', 'span' => ''],
            ['name' => 'defunct_year', 'label' => 'Prestala sa radom (godina)', 'type' => 'number', 'rules' => 'nullable|integer|min:1850|max:2100|gte:founded_year', 'span' => ''],
            ['name' => 'website', 'label' => 'Sajt', 'type' => 'url', 'rules' => 'nullable|url:http,https|max:255'],
            ['name' => 'logo_media_id', 'label' => 'Logo', 'type' => 'media', 'rules' => 'nullable|exists:media,id'],
            ['name' => 'description', 'label' => 'Istorija i opis', 'type' => 'richtext', 'translatable' => true, 'sanitize' => true, 'max' => 60000],
        ];
    }

    protected function columns(): array
    {
        return ['name' => 'Izdavačka kuća', 'city' => 'Grad', 'years' => 'Period', 'albums_count' => 'Albuma', 'link' => 'Na sajtu'];
    }

    protected function query(Request $request): Builder
    {
        return parent::query($request)->withCount('albums');
    }

    protected function column(Model $item, string $key): mixed
    {
        return match ($key) {
            'years' => e(trim(($item->founded_year ?: '?').'–'.($item->defunct_year ?: ''), '?–')),
            'link' => '<a class="text-accent" target="_blank" href="'.e($item->url()).'">otvori ↗</a>',
            default => parent::column($item, $key),
        };
    }
}
