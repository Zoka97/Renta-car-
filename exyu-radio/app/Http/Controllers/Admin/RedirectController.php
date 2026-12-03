<?php

namespace App\Http\Controllers\Admin;

use App\Models\Redirect;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RedirectController extends CrudController
{
    protected string $model = Redirect::class;

    protected string $route = 'redirects';

    protected string $title = 'Redirect Manager';

    protected string $singular = 'preusmerenje';

    protected array $searchable = ['from_path', 'to_url'];

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'from_path', 'label' => 'Stara putanja (npr. /stari-clanak)', 'required' => true, 'rules' => ['required', 'string', 'max:191', 'regex:/^\//'], 'default' => request('from')],
            ['name' => 'to_url', 'label' => 'Nova adresa (putanja /sr/... ili pun URL)', 'required' => true, 'rules' => ['required', 'string', 'max:500', 'regex:#^(/|https?://)#']],
            ['name' => 'status_code', 'label' => 'Tip', 'type' => 'select', 'required' => true, 'options' => [301 => '301 – trajno', 302 => '302 – privremeno', 307 => '307 – privremeno (čuva metod)', 308 => '308 – trajno (čuva metod)', 410 => '410 – trajno uklonjeno'], 'rules' => ['required', Rule::in([301, 302, 307, 308, 410])], 'default' => 301, 'span' => ''],
            ['name' => 'is_active', 'label' => 'Aktivno', 'type' => 'checkbox', 'default' => true, 'span' => ''],
        ];
    }

    protected function columns(): array
    {
        return ['from_path' => 'Sa', 'to_url' => 'Na', 'status_code' => 'Kod', 'hits' => 'Pogodaka', 'last_hit_at' => 'Poslednji put', 'is_active' => 'Aktivno'];
    }

    protected function fillData(Model $item, array $data, Request $request): void
    {
        parent::fillData($item, $data, $request);
        $item->from_path = Redirect::normalizePath($item->from_path);
        validator(['from_path' => $item->from_path], ['from_path' => Rule::unique('redirects')->ignore($item->id)])->validate();
        if (Redirect::normalizePath(parse_url($item->to_url, PHP_URL_PATH) ?? '') === $item->from_path && ! str_starts_with($item->to_url, 'http')) {
            throw \Illuminate\Validation\ValidationException::withMessages(['to_url' => __('Preusmerenje na istu adresu bi napravilo petlju.')]);
        }
    }
}
