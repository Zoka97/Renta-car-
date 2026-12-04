<?php

namespace App\Http\Controllers\Admin;

use App\Models\Place;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class PlaceController extends CrudController
{
    protected string $model = Place::class;

    protected string $route = 'places';

    protected string $title = 'Mesta (muzička mapa)';

    protected string $singular = 'mesto';

    protected array $searchable = ['name', 'country'];

    protected ?string $orderBy = 'name';

    protected string $orderDir = 'asc';

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'name', 'label' => 'Naziv mesta', 'required' => true, 'rules' => 'required|string|max:120', 'span' => ''],
            ['name' => 'country', 'label' => 'Država', 'rules' => 'nullable|string|max:80', 'span' => ''],
            ['name' => 'lat', 'label' => 'Geografska širina (lat)', 'type' => 'number', 'step' => 'any', 'rules' => 'nullable|numeric|between:-90,90|required_with:lng', 'span' => '',
                'help' => 'Npr. 44.786568 (Beograd). Bez koordinata mesto se ne prikazuje na mapi, ali ostaje u spisku.'],
            ['name' => 'lng', 'label' => 'Geografska dužina (lng)', 'type' => 'number', 'step' => 'any', 'rules' => 'nullable|numeric|between:-180,180|required_with:lat', 'span' => ''],
        ];
    }

    protected function columns(): array
    {
        return ['name' => 'Mesto', 'country' => 'Država', 'coords' => 'Koordinate', 'artists_count' => 'Izvođača', 'festivals_count' => 'Festivala'];
    }

    protected function query(Request $request): Builder
    {
        return parent::query($request)->withCount('artists', 'festivals');
    }

    protected function column(Model $item, string $key): mixed
    {
        if ($key === 'coords') {
            return $item->hasCoordinates() ? e(round($item->lat, 4).', '.round($item->lng, 4)) : '<span class="badge badge-gray">'.e(__('nema')).'</span>';
        }

        return parent::column($item, $key);
    }

    protected function rules(?Model $item): array
    {
        return parent::rules($item) + ['name' => 'required|string|max:120'];
    }

    protected function beforeDelete(Model $item): ?string
    {
        return null; // artists/festivals/events keep their data (place is set to null)
    }
}
