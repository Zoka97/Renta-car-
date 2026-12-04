<?php

namespace App\Http\Controllers\Admin;

use App\Models\Album;
use App\Models\ArchiveItem;
use App\Models\Artist;
use App\Models\Festival;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ArchiveItemController extends CrudController
{
    protected string $model = ArchiveItem::class;

    protected string $route = 'archive-items';

    protected string $title = 'Retro arhiva (omoti, plakati, fotografije)';

    protected string $singular = 'stavka arhive';

    protected array $searchable = ['title', 'source'];

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'type', 'label' => 'Vrsta', 'type' => 'select', 'required' => true, 'options' => ArchiveItem::TYPES, 'rules' => 'required|in:'.implode(',', array_keys(ArchiveItem::TYPES)), 'span' => ''],
            ['name' => 'year', 'label' => 'Godina', 'type' => 'number', 'rules' => 'nullable|integer|min:1900|max:2100', 'span' => ''],
            ['name' => 'title', 'label' => 'Naziv / opis', 'translatable' => true, 'required' => true, 'max' => 250],
            ['name' => 'media_id', 'label' => 'Slika (skenirani original)', 'type' => 'media', 'required' => true, 'rules' => 'required|exists:media,id'],
            ['name' => 'artist_id', 'label' => 'Izvođač', 'type' => 'select', 'options' => Artist::options(), 'rules' => 'nullable|exists:artists,id', 'span' => ''],
            ['name' => 'album_id', 'label' => 'Album', 'type' => 'select', 'options' => Album::with('artist')->orderBy('title')->get()->mapWithKeys(fn ($a) => [$a->id => $a->title.' – '.$a->artist?->name])->all(), 'rules' => 'nullable|exists:albums,id', 'span' => ''],
            ['name' => 'festival_id', 'label' => 'Festival', 'type' => 'select', 'options' => Festival::orderBy('name')->pluck('name', 'id')->all(), 'rules' => 'nullable|exists:festivals,id', 'span' => ''],
            ['name' => 'is_published', 'label' => 'Objavljeno na sajtu', 'type' => 'checkbox', 'default' => true, 'span' => ''],
            ['name' => 'source', 'label' => 'Poreklo (zbirka, ustupio…)', 'rules' => 'nullable|string|max:255', 'span' => ''],
            ['name' => 'copyright', 'label' => 'Autorska prava / dozvola', 'rules' => 'nullable|string|max:255', 'span' => '',
                'help' => 'Objavljujte samo materijal za koji imate pravo ili dozvolu nosioca prava.'],
        ];
    }

    protected function columns(): array
    {
        return ['thumb' => '', 'title' => 'Naziv', 'type' => 'Vrsta', 'year' => 'Godina', 'is_published' => 'Objavljeno'];
    }

    protected function query(Request $request): Builder
    {
        return parent::query($request)->with('media')->when($request->query('type'), fn ($q, $t) => $q->where('type', $t));
    }

    protected function filters(Request $request): array
    {
        return ['type' => ['label' => 'Vrsta', 'options' => ArchiveItem::TYPES]];
    }

    protected function column(Model $item, string $key): mixed
    {
        return match ($key) {
            'thumb' => $item->media ? '<img src="'.e($item->media->url(isset($item->media->variants['small']) ? 'small' : null)).'" alt="" class="h-10 w-10 rounded object-cover">' : '',
            'type' => e(ArchiveItem::TYPES[$item->type] ?? $item->type),
            default => parent::column($item, $key),
        };
    }
}
