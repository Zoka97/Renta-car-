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
            return $v ? '<span class="badge badge-green">'.e(__('Da')).'</span>' : '<span class="badge badge-gray">'.e(__('Ne')).'</span>';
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
            if (! isset($f['name'])) {
                continue;
            }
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

    /** Field labels as attribute names in validation messages ("Polje Festival je obavezno" instead of "festival id"). */
    protected function attributeNames(?Model $item): array
    {
        $names = [];
        foreach ($this->fields($item) as $f) {
            if (! isset($f['name'], $f['label'])) {
                continue;
            }
            $label = rtrim(__((string) $f['label']), ' :*');
            $names[$f['name']] = $label;
            if (! empty($f['translatable'])) {
                $names[$f['name'].'.*'] = $label;
                foreach (locales() as $l) {
                    $names[$f['name'].'.'.$l] = $label.' ('.strtoupper($l).')';
                }
            }
        }

        return $names;
    }

    protected function fillData(Model $item, array $data, Request $request): void
    {
        foreach ($this->fields($item) as $f) {
            $type = $f['type'] ?? 'text';
            if ($type === 'translation_status') {
                $item->translation_status = self::cleanTranslationStatus($request->input('translation_status', []));

                continue;
            }
            if (! isset($f['name'])) {
                continue;
            }
            $name = $f['name'];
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

    /** ['field' => 'slug', 'from' => 'name'] → auto-generate unique slugs (per locale for translatable columns). */
    protected ?array $slug = null;

    protected function applySlug(Model $item): void
    {
        if (! $this->slug) {
            return;
        }
        [$field, $from] = [$this->slug['field'] ?? 'slug', $this->slug['from']];
        $translatable = method_exists($item, 'getTranslatableAttributes') && in_array($field, $item->getTranslatableAttributes(), true);
        if ($translatable) {
            $out = [];
            foreach (locales() as $loc) {
                $wanted = $item->t($field, $loc, false) ?: $item->t($from, $loc, false);
                if ($wanted) {
                    $out[$loc] = unique_slug($this->model, $wanted, $loc, $item->getKey(), $field);
                }
            }
            $item->{$field} = $out;
        } else {
            $srcRaw = $item->{$from};
            $src = is_array($srcRaw) ? ($srcRaw[config('exyu.default_locale')] ?? reset($srcRaw)) : $srcRaw;
            $item->{$field} = unique_slug($this->model, $item->{$field} ?: (string) $src, null, $item->getKey(), $field);
        }
    }

    public static function cleanTranslationStatus(mixed $input): array
    {
        $allowed = array_keys(config('exyu.translation_statuses'));
        $out = [];
        foreach (locales() as $loc) {
            $v = is_array($input) ? ($input[$loc] ?? null) : null;
            $out[$loc] = in_array($v, $allowed, true) ? $v : 'missing';
        }

        return $out;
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
        return ['route' => $this->route, 'title' => __($this->title), 'singular' => __($this->singular)];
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
        $data = $request->validate($this->rules(null), [], $this->attributeNames(null));
        $item = new $this->model;
        $this->fillData($item, $data, $request);
        $this->applySlug($item);
        $item->save();
        $this->afterSave($item, $request);

        return redirect()->route("admin.{$this->route}.edit", $item)->with('success', __(':this je sačuvan(a).', ['this' => mb_strtoupper(mb_substr(__($this->singular), 0, 1)).mb_substr(__($this->singular), 1)]));
    }

    public function edit(string $id)
    {
        $item = $this->model::findOrFail($id);

        return view('admin.crud.form', $this->shared() + ['item' => $item, 'fields' => $this->fields($item)] + $this->viewData($item));
    }

    public function update(Request $request, string $id)
    {
        $item = $this->model::findOrFail($id);
        $data = $request->validate($this->rules($item), [], $this->attributeNames($item));
        $this->fillData($item, $data, $request);
        $this->applySlug($item);
        $item->save();
        $this->afterSave($item, $request);

        return back()->with('success', __('Izmene su sačuvane.'));
    }

    public function destroy(string $id)
    {
        $item = $this->model::findOrFail($id);
        if ($msg = $this->beforeDelete($item)) {
            return back()->with('error', $msg);
        }
        $item->delete();

        return redirect()->route("admin.{$this->route}.index")->with('success', __(':this je obrisan(a).', ['this' => mb_strtoupper(mb_substr(__($this->singular), 0, 1)).mb_substr(__($this->singular), 1)]));
    }
}
