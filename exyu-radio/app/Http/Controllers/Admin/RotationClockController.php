<?php

namespace App\Http\Controllers\Admin;

use App\Models\RotationCategory;
use App\Models\RotationClock;
use App\Models\RotationSchedule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class RotationClockController extends CrudController
{
    protected string $model = RotationClock::class;

    protected string $route = 'rotation-clocks';

    protected string $title = 'Satni šabloni';

    protected string $singular = 'šablon';

    protected array $searchable = ['name'];

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'name', 'label' => 'Naziv šablona (npr. „Jutarnji program“)', 'required' => true, 'rules' => 'required|string|max:100'],
            ['name' => 'mode', 'label' => 'Način slaganja sata', 'type' => 'select', 'required' => true, 'options' => RotationClock::MODES, 'default' => 'slots', 'rules' => 'nullable|in:slots,percent', 'span' => '',
                'help' => 'Po procentima: generator raspoređuje aktivne kategorije prema njihovom udelu (Kategorije rotacije).'],
            ['name' => 'jingle_every', 'label' => 'Džingl posle svakih N pesama (prazno = bez džinglova)', 'type' => 'number', 'rules' => 'nullable|integer|min:1|max:20', 'span' => ''],
            ['name' => 'station_id_at_top', 'label' => 'ID stanice na početku sata', 'type' => 'checkbox', 'span' => ''],
            ['type' => 'view', 'view' => 'admin.automation.clock-slots', 'data' => ['categories' => RotationCategory::orderBy('name')->get(), 'shareTotal' => RotationCategory::shareTotal()]],
        ];
    }

    protected function rules(?Model $item): array
    {
        return parent::rules($item) + ['slots' => 'required_unless:mode,percent|array|max:40', 'slots.*' => 'integer|exists:rotation_categories,id'];
    }

    protected function fillData(Model $item, array $data, Request $request): void
    {
        parent::fillData($item, $data, $request);
        $item->slots = array_map('intval', array_values($data['slots'] ?? []));
        $item->jingle_every = $request->input('jingle_every') ?: null;
        $item->mode = $request->input('mode') ?: 'slots';
    }

    protected function columns(): array
    {
        return ['name' => 'Šablon', 'mode' => 'Način', 'slots' => 'Redosled kategorija', 'jingles' => 'Džinglovi', 'used' => 'U rasporedu (sati nedeljno)'];
    }

    protected function column(Model $item, string $key): mixed
    {
        return match ($key) {
            'slots' => $item->categories()->map(fn ($c) => '<span class="badge" style="border-color:'.e($c->color).'">'.e($c->name).'</span>')->implode(' '),
            'mode' => e(__(RotationClock::MODES[$item->mode] ?? $item->mode)),
            'jingles' => e(collect([$item->jingle_every ? __('posle svakih :n pesama', ['n' => $item->jingle_every]) : null, $item->station_id_at_top ? __('ID na početku sata') : null])->filter()->implode(' · ') ?: '—'),
            'used' => (string) RotationSchedule::where('rotation_clock_id', $item->id)->count(),
            default => parent::column($item, $key),
        };
    }
}
