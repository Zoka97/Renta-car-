<?php

namespace App\Http\Controllers\Admin;

use App\Models\Advertiser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AdvertiserController extends CrudController
{
    protected string $model = Advertiser::class;

    protected string $route = 'advertisers';

    protected string $title = 'Oglašivači';

    protected string $singular = 'oglašivač';

    protected array $searchable = ['name', 'company', 'email', 'contact_name'];

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'name', 'label' => 'Naziv (interni)', 'required' => true, 'rules' => 'required|string|max:150', 'span' => ''],
            ['name' => 'company', 'label' => 'Firma', 'rules' => 'nullable|string|max:191', 'span' => ''],
            ['name' => 'contact_name', 'label' => 'Kontakt osoba', 'rules' => 'nullable|string|max:150', 'span' => ''],
            ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'rules' => 'nullable|email|max:191', 'span' => ''],
            ['name' => 'phone', 'label' => 'Telefon', 'rules' => 'nullable|string|max:50', 'span' => ''],
            ['name' => 'is_active', 'label' => 'Aktivan', 'type' => 'checkbox', 'default' => true, 'span' => ''],
            ['name' => 'notes', 'label' => 'Interne beleške (ugovor, cene…)', 'type' => 'textarea', 'rules' => 'nullable|string|max:10000'],
        ];
    }

    protected function columns(): array
    {
        return ['name' => 'Naziv', 'company' => 'Firma', 'email' => 'Email', 'advertisements_count' => 'Reklama', 'report' => 'Izveštaj', 'is_active' => 'Aktivan'];
    }

    protected function query(Request $request): \Illuminate\Database\Eloquent\Builder
    {
        return parent::query($request)->withCount('advertisements');
    }

    protected function column(Model $item, string $key): mixed
    {
        return $key === 'report' ? '<a class="text-accent" href="'.route('admin.ad-reports.index', ['advertiser' => $item->id]).'">CTR izveštaj</a>' : parent::column($item, $key);
    }

    protected function beforeDelete(Model $item): ?string
    {
        return $item->advertisements()->exists() ? 'Oglašivač ima reklame. Obrišite ih ili ih dodelite drugom oglašivaču.' : null;
    }
}
