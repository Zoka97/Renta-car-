<?php

namespace App\Http\Controllers\Admin;

use App\Models\Advertiser;
use App\Models\Sponsorship;
use Illuminate\Database\Eloquent\Model;

/** Section sponsorships: "This section is supported by …" with logo, period and impression/click counts. */
class SponsorshipController extends CrudController
{
    protected string $model = Sponsorship::class;

    protected string $route = 'sponsorships';

    protected string $title = 'Sponzorstva rubrika';

    protected string $singular = 'sponzorstvo';

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'advertiser_id', 'label' => 'Oglašivač (sponzor)', 'type' => 'select', 'required' => true, 'options' => Advertiser::orderBy('name')->pluck('name', 'id')->all(), 'rules' => 'required|exists:advertisers,id', 'span' => ''],
            ['name' => 'target', 'label' => 'Šta se sponzoriše', 'type' => 'select', 'required' => true, 'options' => Sponsorship::targetOptions(), 'rules' => 'required|string|max:40', 'span' => ''],
            ['name' => 'label', 'label' => 'Tekst (npr. „Rubriku podržava“)', 'translatable' => true, 'rules' => 'nullable|array', 'help' => 'Prazno = „Rubriku podržava“.'],
            ['name' => 'logo_media_id', 'label' => 'Logo sponzora', 'type' => 'media', 'rules' => 'nullable|exists:media,id'],
            ['name' => 'target_url', 'label' => 'Link sponzora', 'type' => 'url', 'rules' => 'nullable|url:http,https|max:255', 'help' => 'Linkovi su označeni kao sponzorisani (rel="sponsored").'],
            ['name' => 'starts_on', 'label' => 'Od', 'type' => 'date', 'rules' => 'nullable|date', 'span' => ''],
            ['name' => 'ends_on', 'label' => 'Do', 'type' => 'date', 'rules' => 'nullable|date|after_or_equal:starts_on', 'span' => ''],
            ['name' => 'is_active', 'label' => 'Aktivno', 'type' => 'checkbox', 'default' => true],
        ];
    }

    protected function columns(): array
    {
        return ['advertiser' => 'Sponzor', 'target' => 'Rubrika', 'period' => 'Period', 'stats' => 'Prikazi / klikovi', 'is_active' => 'Aktivno'];
    }

    protected function column(Model $item, string $key): mixed
    {
        return match ($key) {
            'advertiser' => e($item->advertiser?->name),
            'target' => e(Sponsorship::targetOptions()[$item->target] ?? $item->target),
            'period' => e(($item->starts_on?->format('d.m.Y') ?? '…').' – '.($item->ends_on?->format('d.m.Y') ?? '…')),
            'stats' => number_format($item->impressions_count, 0, ',', '.').' / '.number_format($item->clicks_count, 0, ',', '.'),
            default => parent::column($item, $key),
        };
    }
}
