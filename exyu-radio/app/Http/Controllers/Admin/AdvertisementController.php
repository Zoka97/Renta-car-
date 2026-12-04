<?php

namespace App\Http\Controllers\Admin;

use App\Models\AdPlacement;
use App\Models\Advertisement;
use App\Models\Advertiser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdvertisementController extends CrudController
{
    protected string $model = Advertisement::class;

    protected string $route = 'advertisements';

    protected string $title = 'Kampanje i reklame';

    protected string $singular = 'reklama';

    protected array $searchable = ['name', 'campaign'];

    protected function fields(?Model $item): array
    {
        $types = Advertisement::TYPES;
        if (! auth()->user()->hasPermission('ads.html') && ($item?->type !== 'html')) {
            unset($types['html']); // raw HTML/script ads only for users allowed to add third-party code
        }

        return [
            ['type' => 'heading', 'label' => 'Kampanja'],
            ['name' => 'name', 'label' => 'Naziv reklame', 'required' => true, 'rules' => 'required|string|max:150', 'span' => ''],
            ['name' => 'campaign', 'label' => 'Kampanja (grupisanje u izveštajima)', 'rules' => 'nullable|string|max:150', 'span' => ''],
            ['name' => 'advertiser_id', 'label' => 'Oglašivač', 'type' => 'select', 'options' => Advertiser::orderBy('name')->pluck('name', 'id')->all(), 'rules' => 'nullable|exists:advertisers,id', 'span' => ''],
            ['name' => 'ad_placement_id', 'label' => 'Pozicija', 'type' => 'select', 'required' => true, 'options' => AdPlacement::all()->mapWithKeys(fn ($p) => [$p->id => $p->name.($p->width ? " ({$p->width}×{$p->height})" : '')])->all(), 'rules' => 'required|exists:ad_placements,id', 'span' => ''],
            ['name' => 'starts_at', 'label' => 'Početak (prazno = odmah)', 'type' => 'datetime', 'rules' => 'nullable|date', 'span' => ''],
            ['name' => 'ends_at', 'label' => 'Kraj (prazno = bez kraja)', 'type' => 'datetime', 'rules' => 'nullable|date|after_or_equal:starts_at', 'span' => ''],
            ['name' => 'priority', 'label' => 'Prioritet (veći = prikazuje se pre drugih)', 'type' => 'number', 'rules' => 'nullable|integer|min:0|max:100', 'default' => 0, 'span' => ''],
            ['name' => 'weight', 'label' => 'Težina rotacije (isti prioritet)', 'type' => 'number', 'rules' => 'nullable|integer|min:1|max:100', 'default' => 1, 'span' => ''],
            ['name' => 'max_impressions', 'label' => 'Maks. prikaza (prazno = neograničeno)', 'type' => 'number', 'rules' => 'nullable|integer|min:1', 'span' => ''],
            ['name' => 'max_clicks', 'label' => 'Maks. klikova (prazno = neograničeno)', 'type' => 'number', 'rules' => 'nullable|integer|min:1', 'span' => ''],
            ['name' => 'max_per_visitor_day', 'label' => 'Maks. prikaza jednom posetiocu dnevno (prazno = bez ograničenja)', 'type' => 'number', 'rules' => 'nullable|integer|min:1|max:1000', 'span' => '',
                'help' => 'Posetilac se prepoznaje po anonimnom hešu IP adrese (bez kolačića).'],
            ['type' => 'view', 'view' => 'admin.ads.schedule', 'data' => ['weekdays' => Advertisement::WEEKDAYS]],
            ['name' => 'price_model', 'label' => 'Obračun (za izveštaj i budžet)', 'type' => 'select', 'options' => Advertisement::PRICE_MODELS, 'rules' => ['nullable', Rule::in(array_keys(Advertisement::PRICE_MODELS))], 'span' => ''],
            ['name' => 'price', 'label' => 'Cena (CPM = na 1000 prikaza, CPC = po kliku, paušal = ukupno)', 'type' => 'number', 'step' => '0.01', 'rules' => 'nullable|required_with:price_model|numeric|min:0|max:99999999', 'span' => ''],
            ['name' => 'budget', 'label' => 'Budžet (prazno = bez limita; kampanja se zaustavlja kad se potroši)', 'type' => 'number', 'step' => '0.01', 'rules' => 'nullable|numeric|min:0|max:9999999999', 'span' => '',
                'help' => 'Potrošnja se računa samo iz stvarnih prikaza i klikova. Valuta: '.setting('ads.currency', 'RSD').'.'],
            ['name' => 'device', 'label' => 'Uređaji', 'type' => 'select', 'required' => true, 'options' => Advertisement::DEVICES, 'rules' => ['required', Rule::in(array_keys(Advertisement::DEVICES))], 'default' => 'all', 'span' => ''],
            ['name' => 'locale', 'label' => 'Jezik sajta', 'type' => 'select', 'options' => collect(locales())->mapWithKeys(fn ($l) => [$l => strtoupper($l)])->all(), 'rules' => ['nullable', Rule::in(locales())], 'span' => '', 'help' => 'Prazno = svi jezici.'],
            ['type' => 'heading', 'label' => 'Sadržaj reklame'],
            ['name' => 'type', 'label' => 'Tip', 'type' => 'select', 'required' => true, 'options' => $types, 'rules' => ['required', Rule::in(array_keys($types))], 'default' => 'image'],
            ['name' => 'media_id', 'label' => 'Baner (desktop)', 'type' => 'media', 'rules' => 'nullable|required_if:type,image|exists:media,id', 'span' => ''],
            ['name' => 'mobile_media_id', 'label' => 'Baner za mobilne (opciono)', 'type' => 'media', 'rules' => 'nullable|exists:media,id', 'span' => ''],
            ['name' => 'target_url', 'label' => 'Odredišni link', 'type' => 'url', 'rules' => 'nullable|required_if:type,image|url:http,https|max:500'],
            ['name' => 'alt_text', 'label' => 'Alt tekst banera', 'translatable' => true, 'max' => 255],
            ['name' => 'html_code', 'label' => 'HTML / skript kod (tip „HTML“) ili AdSense <ins> kod', 'type' => 'textarea', 'mono' => true, 'rows' => 6, 'rules' => 'nullable|string|max:20000',
                'help' => auth()->user()->hasPermission('ads.html') ? 'Kod se prikazuje bez filtriranja.' : 'Samo korisnici sa dozvolom „ads.html“ mogu menjati ovo polje.'],
            ['name' => 'is_active', 'label' => 'Aktivna', 'type' => 'checkbox', 'default' => true],
        ];
    }

    protected function fillData(Model $item, array $data, Request $request): void
    {
        $oldHtml = $item->html_code;
        parent::fillData($item, $data, $request);
        if (! $request->user()->hasPermission('ads.html')) {
            $item->html_code = $oldHtml; // cannot change third-party code
            if ($item->type === 'html' && ! $item->exists) {
                abort(403);
            }
        }
        $item->priority ??= 0;
        $item->weight ??= 1;
        $days = array_values(array_unique(array_map('intval', (array) $request->input('days', []))));
        $item->days = $days && count($days) < 7 ? $days : null;
        $item->hour_from = $request->filled('hour_from') ? (int) $request->input('hour_from') : null;
        $item->hour_to = $request->filled('hour_to') ? (int) $request->input('hour_to') : null;
        $item->max_per_visitor_day = $request->input('max_per_visitor_day') ?: null;
        if ($item->exists && $item->isDirty(['budget', 'price', 'price_model', 'max_impressions', 'max_clicks', 'ends_at'])) {
            $item->alerts_sent = null; // new limits – alerts may be sent again
        }
    }

    protected function rules(?Model $item): array
    {
        return parent::rules($item) + [
            'days' => 'nullable|array', 'days.*' => 'integer|between:1,7',
            'hour_from' => 'nullable|integer|between:0,23', 'hour_to' => 'nullable|integer|between:1,24|different:hour_from',
        ];
    }

    protected function columns(): array
    {
        return ['name' => 'Reklama', 'placement' => 'Pozicija', 'advertiser' => 'Oglašivač', 'period' => 'Period', 'stats' => 'Prikazi / klikovi / CTR', 'status' => 'Status', 'toggle' => ''];
    }

    protected function query(Request $request): \Illuminate\Database\Eloquent\Builder
    {
        return parent::query($request)->with('placement', 'advertiser')
            ->when($request->query('placement'), fn ($q, $p) => $q->where('ad_placement_id', $p))
            ->when($request->query('advertiser'), fn ($q, $a) => $q->where('advertiser_id', $a));
    }

    protected function filters(Request $request): array
    {
        return [
            'placement' => ['label' => 'Pozicija', 'options' => AdPlacement::pluck('name', 'id')->all()],
            'advertiser' => ['label' => 'Oglašivač', 'options' => Advertiser::orderBy('name')->pluck('name', 'id')->all()],
        ];
    }

    protected function column(Model $item, string $key): mixed
    {
        return match ($key) {
            'placement' => e($item->placement?->name),
            'advertiser' => e($item->advertiser?->name ?? '—'),
            'period' => e(($item->starts_at?->format('d.m.Y') ?? __('odmah')).' – '.($item->ends_at?->format('d.m.Y') ?? '∞')).(($sl = $item->scheduleLabel()) ? '<br><span class="text-[11px] text-muted">'.e($sl).'</span>' : ''),
            'stats' => e(number_format($item->impressions_count, 0, ',', '.').' / '.number_format($item->clicks_count, 0, ',', '.').' / '.number_format($item->ctr(), 2, ',', '.').'%'),
            'status' => '<span class="badge '.($item->statusLabel() === 'Aktivna' ? 'badge-green' : 'badge-gray').'">'.e(__($item->statusLabel())).'</span>',
            'toggle' => '<form method="POST" action="'.route('admin.advertisements.toggle', $item).'">'.csrf_field().'<button class="a-btn a-btn-ghost a-btn-sm">'.e($item->is_active ? __('Pauziraj') : __('Aktiviraj')).'</button></form>',
            default => parent::column($item, $key),
        };
    }

    public function toggle(Advertisement $advertisement)
    {
        $advertisement->update(['is_active' => ! $advertisement->is_active]);

        return back()->with('success', __('Reklama je :advertisement.', ['advertisement' => ($advertisement->is_active ? __('aktivirana') : __('pauzirana'))]));
    }
}
