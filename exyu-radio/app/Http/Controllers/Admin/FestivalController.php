<?php

namespace App\Http\Controllers\Admin;

use App\Models\Festival;
use App\Models\Place;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class FestivalController extends CrudController
{
    protected string $model = Festival::class;

    protected string $route = 'festivals';

    protected string $title = 'Festivali';

    protected string $singular = 'festival';

    protected array $searchable = ['name', 'city'];

    protected ?string $orderBy = 'name';

    protected string $orderDir = 'asc';

    protected ?array $slug = ['field' => 'slug', 'from' => 'name'];

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'name', 'label' => 'Naziv festivala', 'required' => true, 'rules' => 'required|string|max:150'],
            ['name' => 'slug', 'label' => 'URL (slug) – prazno = automatski', 'rules' => 'nullable|string|max:170'],
            ['name' => 'city', 'label' => 'Grad', 'rules' => 'nullable|string|max:80', 'span' => ''],
            ['name' => 'country', 'label' => 'Država', 'rules' => 'nullable|string|max:80', 'span' => ''],
            ['name' => 'place_id', 'label' => 'Mesto na mapi', 'type' => 'select', 'options' => Place::options(), 'rules' => 'nullable|exists:places,id', 'span' => ''],
            ['name' => 'website', 'label' => 'Sajt', 'type' => 'url', 'rules' => 'nullable|url:http,https|max:255', 'span' => ''],
            ['name' => 'first_year', 'label' => 'Prvi put održan', 'type' => 'number', 'rules' => 'nullable|integer|min:1900|max:2100', 'span' => ''],
            ['name' => 'last_year', 'label' => 'Poslednji put (prazno = traje)', 'type' => 'number', 'rules' => 'nullable|integer|min:1900|max:2100|gte:first_year', 'span' => ''],
            ['name' => 'logo_media_id', 'label' => 'Logo', 'type' => 'media', 'rules' => 'nullable|exists:media,id'],
            ['name' => 'description', 'label' => 'Istorija festivala', 'type' => 'richtext', 'translatable' => true, 'sanitize' => true, 'max' => 60000],
            ['type' => 'view', 'view' => 'admin.encyclopedia.festival-editions'],
        ];
    }

    protected function columns(): array
    {
        return ['name' => 'Festival', 'city' => 'Grad', 'first_year' => 'Od', 'editions_count' => 'Izdanja', 'link' => 'Na sajtu'];
    }

    protected function query(Request $request): Builder
    {
        return parent::query($request)->withCount('editions');
    }

    protected function column(Model $item, string $key): mixed
    {
        return $key === 'link' ? '<a class="text-accent" target="_blank" href="'.e($item->url()).'">otvori ↗</a>' : parent::column($item, $key);
    }
}
