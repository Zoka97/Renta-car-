<?php

namespace App\Http\Controllers\Admin;

use App\Models\Tag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class TagController extends CrudController
{
    protected string $model = Tag::class;

    protected string $route = 'tags';

    protected string $title = 'Tagovi';

    protected string $singular = 'tag';

    protected array $searchable = ['name'];

    protected ?array $slug = ['field' => 'slug', 'from' => 'name'];

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'name', 'label' => 'Naziv', 'translatable' => true, 'required' => true, 'max' => 100, 'slugSource' => 'slug'],
            ['name' => 'slug', 'label' => 'URL (slug) – prazno = automatski', 'translatable' => true, 'isSlug' => true, 'max' => 120],
        ];
    }

    protected function columns(): array
    {
        return ['name' => 'Naziv', 'articles_count' => 'Članaka'];
    }

    protected function query(Request $request): \Illuminate\Database\Eloquent\Builder
    {
        return parent::query($request)->withCount('articles');
    }
}
