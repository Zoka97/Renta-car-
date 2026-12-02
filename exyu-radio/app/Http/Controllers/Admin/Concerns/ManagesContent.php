<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Http\Controllers\Admin\CrudController;
use App\Models\CustomField;
use App\Models\PageRevision;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Shared logic for pages and articles: status/scheduling, SEO per locale, custom fields, revisions, autosave. */
trait ManagesContent
{
    protected function baseRules(): array
    {
        $def = config('exyu.default_locale');

        return [
            'title' => 'required|array', "title.$def" => 'required|string|max:255', 'title.*' => 'nullable|string|max:255',
            'slug' => 'nullable|array', 'slug.*' => 'nullable|string|max:191',
            'status' => ['required', Rule::in(array_keys(config('exyu.content_statuses')))],
            'published_at' => 'nullable|date',
            'translation_status' => 'nullable|array',
            'seo' => 'nullable|array',
            'seo.*.title' => 'nullable|string|max:255', 'seo.*.description' => 'nullable|string|max:500', 'seo.*.focus_keyword' => 'nullable|string|max:120',
            'seo.*.canonical_url' => 'nullable|url:http,https|max:500', 'seo.*.og_title' => 'nullable|string|max:255', 'seo.*.og_description' => 'nullable|string|max:500',
            'seo.*.og_image_media_id' => 'nullable|exists:media,id',
            'cf' => 'nullable|array',
            'revision_note' => 'nullable|string|max:255',
        ];
    }

    /** Fill shared columns: title, slug, status, schedule, translation status, custom fields. */
    protected function fillCommon(Model $item, Request $request, string $entity, bool $canPublish = true): void
    {
        $item->title = array_map(fn ($v) => trim((string) $v), array_intersect_key((array) $request->input('title', []), array_flip(locales())));
        $slugs = [];
        foreach (locales() as $loc) {
            $wanted = $request->input("slug.$loc") ?: ($item->title[$loc] ?? null);
            if ($wanted) {
                $slugs[$loc] = unique_slug($item::class, $wanted, $loc, $item->getKey());
            }
        }
        $item->slug = $slugs;

        $status = $request->input('status');
        $at = $request->filled('published_at') ? \Illuminate\Support\Carbon::parse($request->input('published_at'), config('app.timezone')) : null;
        if ($status === 'published') {
            $at ??= $item->published_at ?? now();
            if ($at->isFuture()) {
                $status = 'scheduled';
            }
        } elseif ($status === 'scheduled') {
            if (! $at) {
                throw \Illuminate\Validation\ValidationException::withMessages(['published_at' => 'Za zakazanu objavu unesite datum i vreme.']);
            }
        }
        if (! $canPublish) {
            // Without the publish permission the status/date cannot be changed (new content stays a draft).
            $status = $item->exists ? $item->getOriginal('status') : 'draft';
            $at = $item->exists ? $item->getOriginal('published_at') : null;
        }
        $item->status = $status;
        $item->published_at = $at;
        $item->translation_status = CrudController::cleanTranslationStatus($request->input('translation_status', []));
        $item->custom_fields = $this->cleanCustomFields($entity, (array) $request->input('cf', []));
    }

    protected function cleanCustomFields(string $entity, array $input): array
    {
        $out = [];
        foreach (CustomField::for($entity) as $f) {
            $raw = $input[$f->key] ?? null;
            $clean = function ($v) use ($f) {
                return match ($f->type) {
                    'number' => is_numeric($v) ? $v + 0 : null,
                    'boolean' => (bool) $v,
                    'url' => filter_var($v, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $v) ? mb_substr($v, 0, 500) : null,
                    'date' => $v && strtotime($v) ? date('Y-m-d', strtotime($v)) : null,
                    'select' => in_array($v, (array) $f->options, true) ? $v : null,
                    'image' => (int) $v ?: null,
                    default => $v === null ? null : mb_substr(strip_tags((string) $v), 0, 10000),
                };
            };
            $out[$f->key] = $f->is_translatable
                ? collect(locales())->mapWithKeys(fn ($l) => [$l => $clean(is_array($raw) ? ($raw[$l] ?? null) : null)])->all()
                : $clean(is_array($raw) ? null : $raw);
        }

        return $out;
    }

    protected function saveSeoFrom(Model $item, Request $request): void
    {
        $seo = [];
        foreach ((array) $request->input('seo', []) as $loc => $d) {
            $seo[$loc] = array_map(fn ($v) => is_string($v) ? trim($v) : $v, (array) $d) + ['robots_index' => false, 'robots_follow' => false];
            $seo[$loc]['robots_index'] = ! empty($d['robots_index']);
            $seo[$loc]['robots_follow'] = ! empty($d['robots_follow']);
            $seo[$loc] = array_map(fn ($v) => $v === '' ? null : $v, $seo[$loc]);
        }
        $item->saveSeo($seo);
    }

    protected function seoValues(?Model $item): array
    {
        $out = [];
        foreach (locales() as $loc) {
            $s = $item?->seoFor($loc);
            $out[$loc] = $s ? $s->only(['title', 'description', 'focus_keyword', 'canonical_url', 'og_title', 'og_description', 'og_image_media_id', 'robots_index', 'robots_follow'])
                : ['robots_index' => true, 'robots_follow' => true];
        }

        return $out;
    }

    /** POST …/autosave – stores a draft revision without touching the live content. */
    protected function doAutosave(Model $item, Request $request, callable $snapshot)
    {
        $data = $snapshot($request);
        $item->revisions()->where('is_autosave', true)->where('user_id', auth()->id())->delete();
        $item->createRevision('Automatski sačuvan nacrt', true, $data);

        return response()->json(['ok' => true, 'time' => now()->format('H:i:s')]);
    }

    protected function revisionList(Model $item)
    {
        return $item->revisions()->with('user')->limit(100)->get();
    }

    protected function doRestore(Model $item, PageRevision $revision)
    {
        abort_unless($revision->revisionable_id === $item->id && $revision->revisionable_type === $item->getMorphClass(), 404);
        $item->restoreRevision($revision);

        return back()->with('success', 'Vraćena je verzija '.$revision->version.' ('.$revision->created_at->format('d.m.Y H:i').'). Trenutna verzija je sačuvana u istoriji.');
    }
}
