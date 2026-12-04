<?php

namespace App\Http\Controllers\Admin;

use App\Models\SongOfDay;
use App\Models\Track;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SongOfDayController extends CrudController
{
    protected string $model = SongOfDay::class;

    protected string $route = 'songs-of-day';

    protected string $title = 'Pesma dana';

    protected string $singular = 'pesma dana';

    protected ?string $orderBy = 'day';

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'day', 'label' => 'Datum', 'type' => 'date', 'required' => true, 'default' => $item ? null : today()->toDateString(),
                'rules' => ['required', 'date', Rule::unique('songs_of_day', 'day')->ignore($item?->id)], 'span' => ''],
            ['name' => 'track_id', 'label' => 'Pesma iz muzičke biblioteke', 'type' => 'select', 'required' => true,
                'options' => Track::with('artist')->orderBy('title')->limit(5000)->get()->mapWithKeys(fn ($t) => [$t->id => $t->title.' – '.$t->artist?->name.($t->release_year ? ' ('.$t->release_year.')' : '')])->all(),
                'rules' => 'required|exists:tracks,id', 'span' => ''],
            ['name' => 'note', 'label' => 'Zašto baš ova pesma (priča, kontekst)', 'type' => 'textarea', 'rows' => 4, 'translatable' => true, 'max' => 3000],
        ];
    }

    protected function fillData(Model $item, array $data, Request $request): void
    {
        parent::fillData($item, $data, $request);
        $item->is_auto = false;
        $item->chosen_by = $request->user()->id;
    }

    protected function columns(): array
    {
        return ['day' => 'Datum', 'track' => 'Pesma', 'how' => 'Izbor'];
    }

    protected function query(Request $request): Builder
    {
        return parent::query($request)->with('track.artist', 'chooser');
    }

    protected function column(Model $item, string $key): mixed
    {
        return match ($key) {
            'day' => e($item->day->format('d.m.Y')).($item->day->isToday() ? ' <span class="badge badge-green">danas</span>' : ''),
            'track' => e(($item->track?->title ?? '?').' – '.($item->track?->artist?->name ?? '')),
            'how' => $item->is_auto ? '<span class="badge badge-gray">'.e(__('automatski iz biblioteke')).'</span>' : e(__('urednik: :name', ['name' => $item->chooser?->name ?? '—'])),
            default => parent::column($item, $key),
        };
    }
}
