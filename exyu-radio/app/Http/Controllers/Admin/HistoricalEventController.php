<?php

namespace App\Http\Controllers\Admin;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Festival;
use App\Models\HistoricalEvent;
use App\Models\Place;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class HistoricalEventController extends CrudController
{
    protected string $model = HistoricalEvent::class;

    protected string $route = 'historical-events';

    protected string $title = 'Istorijski događaji';

    protected string $singular = 'događaj';

    protected array $searchable = ['title', 'source'];

    protected ?string $orderBy = 'event_year';

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'title', 'label' => 'Naslov događaja', 'translatable' => true, 'required' => true, 'max' => 250],
            ['name' => 'event_year', 'label' => 'Godina', 'type' => 'number', 'required' => true, 'rules' => 'required|integer|min:1900|max:2100', 'span' => ''],
            ['name' => 'event_month', 'label' => 'Mesec (ako je poznat)', 'type' => 'number', 'rules' => 'nullable|integer|min:1|max:12', 'span' => ''],
            ['name' => 'event_day', 'label' => 'Dan (ako je poznat)', 'type' => 'number', 'rules' => 'nullable|integer|min:1|max:31|required_with:event_month', 'span' => '',
                'help' => 'Samo događaji sa tačnim danom i mesecom pojavljuju se u „Na današnji dan“.'],
            ['name' => 'is_published', 'label' => 'Objavljeno na sajtu', 'type' => 'checkbox', 'default' => true, 'span' => ''],
            ['name' => 'body', 'label' => 'Opis', 'type' => 'textarea', 'rows' => 5, 'translatable' => true, 'max' => 10000],
            ['type' => 'heading', 'label' => 'Povezano'],
            ['name' => 'artist_id', 'label' => 'Izvođač', 'type' => 'select', 'options' => Artist::options(), 'rules' => 'nullable|exists:artists,id', 'span' => ''],
            ['name' => 'album_id', 'label' => 'Album', 'type' => 'select', 'options' => Album::with('artist')->orderBy('title')->get()->mapWithKeys(fn ($a) => [$a->id => $a->title.' – '.$a->artist?->name])->all(), 'rules' => 'nullable|exists:albums,id', 'span' => ''],
            ['name' => 'festival_id', 'label' => 'Festival', 'type' => 'select', 'options' => Festival::orderBy('name')->pluck('name', 'id')->all(), 'rules' => 'nullable|exists:festivals,id', 'span' => ''],
            ['name' => 'place_id', 'label' => 'Mesto', 'type' => 'select', 'options' => Place::options(), 'rules' => 'nullable|exists:places,id', 'span' => ''],
            ['name' => 'media_id', 'label' => 'Slika', 'type' => 'media', 'rules' => 'nullable|exists:media,id'],
            ['type' => 'heading', 'label' => 'Izvor (obavezno za proverljivost)'],
            ['name' => 'source', 'label' => 'Izvor (knjiga, časopis, intervju…)', 'required' => true, 'rules' => 'required|string|max:255', 'span' => ''],
            ['name' => 'source_url', 'label' => 'Link ka izvoru', 'type' => 'url', 'rules' => 'nullable|url:http,https|max:255', 'span' => ''],
        ];
    }

    protected function rules(?Model $item): array
    {
        $r = parent::rules($item);
        $r['event_day'] = ['nullable', 'integer', 'min:1', 'max:31', 'required_with:event_month', function ($attr, $v, $fail) {
            $m = (int) request('event_month');
            if ($v && $m && ! checkdate($m, (int) $v, (int) request('event_year') ?: 2000)) {
                $fail(__('Datum ne postoji.'));
            }
        }];

        return $r;
    }

    protected function fillData(Model $item, array $data, Request $request): void
    {
        parent::fillData($item, $data, $request);
        if (! $item->event_month) {
            $item->event_day = null;
        }
    }

    protected function columns(): array
    {
        return ['date' => 'Datum', 'title' => 'Događaj', 'related' => 'Povezano', 'is_published' => 'Objavljeno'];
    }

    protected function query(Request $request): Builder
    {
        return parent::query($request)->with('artist', 'festival')->orderBy('event_month')->orderBy('event_day')
            ->when($request->query('decade'), fn ($q, $d) => $q->whereBetween('event_year', [(int) $d, (int) $d + 9]));
    }

    protected function filters(Request $request): array
    {
        return ['decade' => ['label' => 'Decenija', 'options' => collect(range(1950, 2020, 10))->mapWithKeys(fn ($d) => [$d => $d.'-e'])->all()]];
    }

    protected function column(Model $item, string $key): mixed
    {
        return match ($key) {
            'date' => e($item->dateLabel()),
            'related' => e(collect([$item->artist?->name, $item->festival?->name])->filter()->implode(', ')),
            default => parent::column($item, $key),
        };
    }
}
