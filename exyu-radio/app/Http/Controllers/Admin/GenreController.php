<?php

namespace App\Http\Controllers\Admin;

use App\Models\Genre;
use Illuminate\Database\Eloquent\Model;

class GenreController extends CrudController
{
    protected string $model = Genre::class;

    protected string $route = 'genres';

    protected string $title = 'Žanrovi';

    protected string $singular = 'žanr';

    protected array $searchable = ['name'];

    protected ?array $slug = ['field' => 'slug', 'from' => 'name'];

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'name', 'label' => 'Naziv', 'translatable' => true, 'required' => true, 'max' => 100],
            ['name' => 'slug', 'label' => 'Slug – prazno = automatski', 'rules' => 'nullable|string|max:120'],
        ];
    }

    protected function columns(): array
    {
        return ['name' => 'Naziv', 'slug' => 'Slug'];
    }
}
