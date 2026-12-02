<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Generic CRUD for simple CMS entities. Subclasses describe fields and list columns;
 * rendering, validation and saving are shared (admin/crud/index + admin/crud/form views).
 */
abstract class CrudController extends Controller
{
    /** @var class-string<Model> */
    protected string $model;

    protected string $route;      // e.g. 'categories' → admin.categories.*

    protected string $title;      // plural, e.g. 'Kategorije'

    protected string $singular;   // e.g. 'kategorija'

    protected array $searchable = [];

    protected int $perPage = 25;

    protected ?string $orderBy = 'id';

    protected string $orderDir = 'desc';

    /** Field definitions (see components/admin/field.blade.php). */
    abstract protected function fields(?Model $item): array;

    /** List columns: key => label; values rendered via column() */
    abstract protected function columns(): array;

    protected function column(Model $item, string $key): mixed
    {
        $v = method_exists($item, 't') && in_array($key, $item->getTranslatableAttributes(), true) ? $item->t($key) : data_get($item, $key);
        if (is_bool($v)) {
            return $v ? '<span class="badge badge-green">Da</span>' : '<span class="badge badge-gray">Ne</span>';
        }
        if ($v instanceof Carbon) {
            return e($v->format('d.m.Y H:i'));
        }

        return e(is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : (string) $v);
    }

    protected function query(Request $request): Builder
    {
        $q = $this->model::query();
        if (($term = trim((string) $request->query('q'))) && $this->searchable) {
            $q->where(function ($w) use ($term) {
                foreach ($this->searchable as $col) {
                    $inst = new $this->model;
                    if (method_exists($inst, 'getTranslatableAttributes') && in_array($col, $inst->getTranslatableAttributes(), true)) {
                        foreach (locales() as $l) {
                            $w->orWhere("$col->$l", 'like', "%$term%");
                        }
                    } else {
                        $w->orWhere($col, 'like', "%$term%");
                    }
                }
            });
        }
        if ($this->orderBy) {
            $q->orderBy($this->orderBy, $this->orderDir);
        }

        return $q;
    }

    protected function rules(?Model $item): array
    {
        $rules = [];
        foreach ($this->fields($item) as $f) {
            if (isset($f['rules'])) {
                $rules[$f['name']] = $f['rules'];
            }
            if (! empty($f['translatable'])) {
                $rules[$f['name']] = $rules[$f['name']] ?? 'nullable|array';
                $rules[$f['name'].'.*'] = $f['itemRules'] ?? 'nullable|string|max:'.($f['max'] ?? 65000);
                if (! empty($f['required'])) {
                    $rules[$f['name'].'.'.config('exyu.default_locale')] = 'required|string|max:'.($f['max'] ?? 65000);
                }
            }
        }

        return $rules;
    }

    protected function fillData(Model $item, array $data, Request $request): void
    {
        foreach ($this->fields($item) as $f) {
            $name = $f['name'];
            $type = $f['type'] ?? 'text';
            if (! empty($f['virtual']) || ! array_key_exists($name, $data) && $type !== 'checkbox') {
                continue;
            }
            $v = $data[$name] ?? null;
            if ($type === 'checkbox') {
                $v = $request->boolean($name);
            } elseif ($type === 'password') {
                if (blank($v)) {
                    continue;
                }
            } elseif (! empty($f['translatable']) && is_array($v)) {
                $v = array_map(fn ($x) => is_string($x) ? trim($x) : $x, $v);
                if (! empty($f['sanitize'])) {
                    $v = array_map(fn ($x) => app(\App\Services\HtmlSanitizer::class)->clean($x), $v);
                }
            } elseif ($v === '') {
                $v = null;
            }
            $item->{$name} = $v;
        }
    }

    protected function afterSave(Model $item, Request $request): void {}

    protected function beforeDelete(Model $item): ?string
    {
        return null;
    }

    protected function viewData(?Model $item): array
    {
        return [];
    }

    protected function shared(): array
    {
        return ['route' => $this->route, 'title' => $this->title, 'singular' => $this->singular];
    }

    public function index(Request $request)
    {
        $items = $this->query($request)->paginate($this->perPage)->withQueryString();

        return view('admin.crud.index', $this->shared() + [
            'items' => $items, 'columns' => $this->columns(), 'ctrl' => $this, 'searchable' => (bool) $this->searchable,
            'filters' => $this->filters($request),
        ]);
    }

    protected function filters(Request $request): array
    {
        return [];
    }

    public function renderColumn(Model $item, string $key): string
    {
        return (string) $this->column($item, $key);
    }

    public function create()
    {
        return view('admin.crud.form', $this->shared() + ['item' => null, 'fields' => $this->fields(null)] + $this->viewData(null));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(null));
        $item = new $this->model;
        $this->fillData($item, $data, $request);
        $item->save();
        $this->afterSave($item, $request);

        return redirect()->route("admin.{$this->route}.edit", $item)->with('success', ucfirst($this->singular).' je sačuvan(a).');
    }

    public function edit(string $id)
    {
        $item = $this->model::findOrFail($id);

        return view('admin.crud.form', $this->shared() + ['item' => $item, 'fields' => $this->fields($item)] + $this->viewData($item));
    }

    public function update(Request $request, string $id)
    {
        $item = $this->model::findOrFail($id);
        $data = $request->validate($this->rules($item));
        $this->fillData($item, $data, $request);
        $item->save();
        $this->afterSave($item, $request);

        return back()->with('success', 'Izmene su sačuvane.');
    }

    public function destroy(string $id)
    {
        $item = $this->model::findOrFail($id);
        if ($msg = $this->beforeDelete($item)) {
            return back()->with('error', $msg);
        }
        $item->delete();

        return redirect()->route("admin.{$this->route}.index")->with('success', ucfirst($this->singular).' je obrisan(a).');
    }
}
