<?php

namespace App\Http\Controllers\Admin;

use App\Models\Gallery;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class GalleryController extends CrudController
{
    protected string $model = Gallery::class;

    protected string $route = 'galleries';

    protected string $title = 'Galerije';

    protected string $singular = 'galerija';

    protected array $searchable = ['title'];

    protected ?array $slug = ['field' => 'slug', 'from' => 'title'];

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'title', 'label' => 'Naziv galerije', 'translatable' => true, 'required' => true, 'max' => 191],
            ['name' => 'slug', 'label' => 'URL (slug) – prazno = automatski', 'rules' => 'nullable|string|max:191'],
            ['name' => 'description', 'label' => 'Opis', 'type' => 'textarea', 'translatable' => true, 'max' => 5000],
            ['name' => 'media_ids', 'label' => 'Fotografije (prevucite za promenu redosleda)', 'type' => 'media_multiple', 'virtual' => true, 'rules' => 'nullable|array|max:500',
                'value' => $item ? $item->media()->pluck('media.id')->all() : []],
            ['name' => 'is_published', 'label' => 'Objavljena (vidljiva na stranici galerije)', 'type' => 'checkbox', 'default' => true],
        ];
    }

    protected function rules(?Model $item): array
    {
        return parent::rules($item) + ['media_ids.*' => 'integer|exists:media,id'];
    }

    protected function columns(): array
    {
        return ['title' => 'Naziv', 'media_count' => 'Fotografija', 'is_published' => 'Objavljena', 'updated_at' => 'Izmenjena'];
    }

    protected function query(Request $request): \Illuminate\Database\Eloquent\Builder
    {
        return parent::query($request)->withCount('media');
    }

    protected function afterSave(Model $item, Request $request): void
    {
        $sync = [];
        foreach (array_values((array) $request->input('media_ids', [])) as $i => $id) {
            $sync[(int) $id] = ['sort_order' => $i];
        }
        $item->media()->sync($sync);
    }
}
