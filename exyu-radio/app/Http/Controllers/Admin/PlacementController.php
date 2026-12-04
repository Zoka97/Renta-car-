<?php

namespace App\Http\Controllers\Admin;

use App\Models\AdPlacement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PlacementController extends CrudController
{
    protected string $model = AdPlacement::class;

    protected string $route = 'placements';

    protected string $title = 'Reklamne pozicije';

    protected string $singular = 'pozicija';

    protected ?string $orderBy = 'id';

    protected string $orderDir = 'asc';

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'name', 'label' => 'Naziv', 'required' => true, 'rules' => 'required|string|max:100', 'span' => ''],
            ['name' => 'code', 'label' => 'Kod (koristi se u blokovima i sekcijama)', 'required' => true, 'rules' => ['required', 'regex:/^[a-z0-9_-]{2,40}$/', Rule::unique('ad_placements')->ignore($item?->id)], 'span' => ''],
            ['name' => 'width', 'label' => 'Preporučena širina (px)', 'type' => 'number', 'rules' => 'nullable|integer|min:1|max:5000', 'span' => ''],
            ['name' => 'height', 'label' => 'Preporučena visina (px)', 'type' => 'number', 'rules' => 'nullable|integer|min:1|max:5000', 'span' => ''],
            ['name' => 'adsense_slot', 'label' => 'AdSense slot ID (opciono, kada nema aktivne kampanje)', 'rules' => 'nullable|regex:/^\d{6,20}$/'],
            ['name' => 'description', 'label' => 'Opis (gde se nalazi na sajtu)', 'type' => 'textarea', 'rules' => 'nullable|string|max:1000'],
            ['name' => 'is_active', 'label' => 'Aktivna', 'type' => 'checkbox', 'default' => true],
        ];
    }

    protected function columns(): array
    {
        return ['name' => 'Naziv', 'code' => 'Kod', 'size' => 'Dimenzije', 'advertisements_count' => 'Reklama', 'is_active' => 'Aktivna'];
    }

    protected function query(Request $request): \Illuminate\Database\Eloquent\Builder
    {
        return parent::query($request)->withCount('advertisements');
    }

    protected function column(Model $item, string $key): mixed
    {
        return $key === 'size' ? e($item->width && $item->height ? "{$item->width}×{$item->height}" : '—') : parent::column($item, $key);
    }

    protected function beforeDelete(Model $item): ?string
    {
        return $item->advertisements()->exists() ? 'Na ovoj poziciji postoje reklame.' : null;
    }
}
