<?php

namespace App\Http\Controllers\Admin;

use App\Models\Category;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class CategoryController extends CrudController
{
    protected string $model = Category::class;

    protected string $route = 'categories';

    protected string $title = 'Kategorije magazina';

    protected string $singular = 'kategorija';

    protected array $searchable = ['name'];

    protected ?string $orderBy = 'sort_order';

    protected string $orderDir = 'asc';

    protected ?array $slug = ['field' => 'slug', 'from' => 'name'];

    protected function fields(?Model $item): array
    {
        $parents = Category::when($item, fn ($q) => $q->whereKeyNot($item->id))->orderBy('sort_order')->get()->mapWithKeys(fn ($c) => [$c->id => $c->t('name')])->all();

        return [
            ['name' => 'name', 'label' => 'Naziv', 'translatable' => true, 'required' => true, 'max' => 150, 'slugSource' => 'slug'],
            ['name' => 'slug', 'label' => 'URL (slug) – prazno = automatski', 'translatable' => true, 'isSlug' => true, 'max' => 180],
            ['name' => 'description', 'label' => 'Opis', 'type' => 'textarea', 'translatable' => true, 'max' => 5000],
            ['name' => 'parent_id', 'label' => 'Nadređena kategorija (za podkategorije)', 'type' => 'select', 'options' => $parents, 'rules' => 'nullable|exists:categories,id', 'span' => ''],
            ['name' => 'sort_order', 'label' => 'Redosled', 'type' => 'number', 'rules' => 'nullable|integer|min:0|max:100000', 'default' => 0, 'span' => ''],
            ['name' => 'image_media_id', 'label' => 'Slika', 'type' => 'media', 'rules' => 'nullable|exists:media,id'],
            ['name' => 'is_active', 'label' => 'Aktivna (vidljiva na sajtu)', 'type' => 'checkbox', 'default' => true],
            ['type' => 'translation_status'],
        ];
    }

    protected function columns(): array
    {
        return ['name' => 'Naziv', 'parent' => 'Nadređena', 'articles_count' => 'Članaka', 'tstatus' => 'Prevod', 'is_active' => 'Aktivna', 'sort_order' => 'Redosled'];
    }

    protected function query(Request $request): \Illuminate\Database\Eloquent\Builder
    {
        return parent::query($request)->withCount('articles')->with('parent');
    }

    protected function column(Model $item, string $key): mixed
    {
        return match ($key) {
            'parent' => e($item->parent?->t('name') ?? '—'),
            'tstatus' => view('components.admin.tstatus-badges', ['model' => $item])->render(),
            default => parent::column($item, $key),
        };
    }

    protected function afterSave(Model $item, Request $request): void
    {
        flush_menu_cache();
    }
}
