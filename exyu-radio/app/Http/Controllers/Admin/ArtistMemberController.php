<?php

namespace App\Http\Controllers\Admin;

use App\Models\Artist;
use App\Models\ArtistMember;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ArtistMemberController extends CrudController
{
    protected string $model = ArtistMember::class;

    protected string $route = 'artist-members';

    protected string $title = 'Članovi bendova';

    protected string $singular = 'članstvo';

    protected ?string $orderBy = 'band_id';

    protected function fields(?Model $item): array
    {
        $artists = Artist::options();

        return [
            ['name' => 'band_id', 'label' => 'Grupa / bend', 'type' => 'select', 'required' => true, 'options' => $artists, 'rules' => 'required|exists:artists,id', 'span' => '', 'default' => request('band')],
            ['name' => 'member_id', 'label' => 'Član (izvođač iz arhive)', 'type' => 'select', 'required' => true, 'options' => $artists, 'rules' => 'required|exists:artists,id|different:band_id', 'span' => '',
                'help' => 'Članovi se vode kao izvođači (vrsta „Solo izvođač / muzičar“), pa se njihova strana povezuje sa svim bendovima u kojima su svirali.'],
            ['name' => 'role', 'label' => 'Uloga / instrument', 'rules' => 'nullable|string|max:120', 'placeholder' => 'npr. vokal, gitara', 'span' => ''],
            ['name' => 'sort_order', 'label' => 'Redosled', 'type' => 'number', 'rules' => 'nullable|integer|min:0|max:999', 'default' => 0, 'span' => ''],
            ['name' => 'from_year', 'label' => 'Od godine', 'type' => 'number', 'rules' => 'nullable|integer|min:1900|max:2100', 'span' => ''],
            ['name' => 'to_year', 'label' => 'Do godine (prazno = i dalje)', 'type' => 'number', 'rules' => 'nullable|integer|min:1900|max:2100|gte:from_year', 'span' => ''],
        ];
    }

    protected function fillData(Model $item, array $data, Request $request): void
    {
        parent::fillData($item, $data, $request);
        $item->sort_order = (int) ($data['sort_order'] ?? 0);
    }

    protected function columns(): array
    {
        return ['band' => 'Bend', 'member' => 'Član', 'role' => 'Uloga', 'years' => 'Period'];
    }

    protected function query(Request $request): Builder
    {
        return parent::query($request)->with('band', 'member')
            ->when($request->query('band'), fn ($q, $b) => $q->where('band_id', $b))
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->whereHas('band', fn ($a) => $a->where('name', 'like', "%$t%"))->orWhereHas('member', fn ($a) => $a->where('name', 'like', "%$t%"))));
    }

    protected function filters(Request $request): array
    {
        return ['band' => ['label' => 'Bend', 'options' => Artist::where('kind', 'band')->whereHas('members')->orderBy('name')->pluck('name', 'id')->all()]];
    }

    protected function column(Model $item, string $key): mixed
    {
        return match ($key) {
            'band' => e($item->band?->name), 'member' => e($item->member?->name), 'years' => e($item->years()),
            default => parent::column($item, $key),
        };
    }
}
