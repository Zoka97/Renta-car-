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
            ['type' => 'view', 'view' => 'admin.automation.clock-slots', 'data' => ['categories' => RotationCategory::orderBy('name')->get()]],
        ];
    }

    protected function rules(?Model $item): array
    {
        return parent::rules($item) + ['slots' => 'required|array|min:1|max:40', 'slots.*' => 'integer|exists:rotation_categories,id'];
    }

    protected function fillData(Model $item, array $data, Request $request): void
    {
        parent::fillData($item, $data, $request);
        $item->slots = array_map('intval', array_values($data['slots']));
    }

    protected function columns(): array
    {
        return ['name' => 'Šablon', 'slots' => 'Redosled kategorija', 'used' => 'U rasporedu (sati nedeljno)'];
    }

    protected function column(Model $item, string $key): mixed
    {
        return match ($key) {
            'slots' => $item->categories()->map(fn ($c) => '<span class="badge" style="border-color:'.e($c->color).'">'.e($c->name).'</span>')->implode(' '),
            'used' => (string) RotationSchedule::where('rotation_clock_id', $item->id)->count(),
            default => parent::column($item, $key),
        };
    }
}
