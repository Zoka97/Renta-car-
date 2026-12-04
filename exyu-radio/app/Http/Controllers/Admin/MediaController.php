<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MediaController extends Controller
{
    private function filtered(Request $request)
    {
        return Media::query()
            ->when(trim((string) $request->query('q')), function ($q, $term) {
                $q->where(fn ($w) => $w->where('original_name', 'like', "%$term%")->orWhere('alt', 'like', "%$term%")->orWhere('folder', 'like', "%$term%"));
            })
            ->when($request->query('type') === 'image', fn ($q) => $q->where('mime_type', 'like', 'image/%'))
            ->when($request->query('type') === 'document', fn ($q) => $q->where('mime_type', 'not like', 'image/%'))
            ->when($request->query('folder'), fn ($q, $f) => $q->where('folder', $f))
            ->latest('id');
    }

    public function index(Request $request)
    {
        return view('admin.media.index', [
            'items' => $this->filtered($request)->paginate(48)->withQueryString(),
            'folders' => Media::whereNotNull('folder')->distinct()->orderBy('folder')->pluck('folder'),
            'total' => Media::count(),
            'size' => (int) Media::sum('size'),
            'maxKb' => config('exyu.upload.max_kb'),
            'extensions' => config('exyu.upload.extensions'),
        ]);
    }

    public function picker(Request $request)
    {
        $p = $this->filtered($request)->paginate(30);

        return response()->json(['data' => collect($p->items())->map->toPickerArray(), 'last_page' => $p->lastPage()]);
    }

    public function store(Request $request, MediaService $media)
    {
        $request->validate(['file' => 'required|file|max:'.config('exyu.upload.max_kb'), 'folder' => 'nullable|string|max:100']);
        $m = $media->store($request->file('file'), $request->input('folder'), $request->user()->id);

        if ($request->expectsJson()) {
            return response()->json($m->toPickerArray(), 201);
        }

        return back()->with('success', __('Fajl je otpremljen.'));
    }

    public function update(Request $request, Media $media)
    {
        $data = $request->validate([
            'alt' => 'nullable|array', 'alt.*' => 'nullable|string|max:255',
            'title' => 'nullable|array', 'title.*' => 'nullable|string|max:255',
            'caption' => 'nullable|array', 'caption.*' => 'nullable|string|max:1000',
            'folder' => 'nullable|string|max:100',
            'license' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(Media::LICENSES))],
            'credit' => 'nullable|string|max:255', 'source_url' => 'nullable|url|max:500', 'rights_confirmed' => 'nullable|boolean',
        ]);
        $media->fill([
            'alt' => array_filter($data['alt'] ?? []),
            'title' => array_filter($data['title'] ?? []),
            'caption' => array_filter($data['caption'] ?? []),
            'folder' => ! empty($data['folder']) ? exyu_slug($data['folder'], 100) : null,
        ]);
        if ($request->has('license')) {
            $media->fill(['license' => $data['license'] ?? null, 'credit' => $data['credit'] ?? null, 'source_url' => $data['source_url'] ?? null,
                'rights_confirmed' => $request->boolean('rights_confirmed') && ($data['license'] ?? 'unknown') !== 'unknown']);
        }
        $media->save();

        return $request->expectsJson() ? response()->json($media->toPickerArray()) : back()->with('success', __('Podaci o fajlu su sačuvani.'));
    }

    public function destroy(Request $request, Media $media, MediaService $service)
    {
        $usage = $this->usage($media);
        if ($usage && ! $request->boolean('force')) {
            return back()->with('error', __('Fajl se koristi (:usage). Potvrdite brisanje opcijom „Obriši i pored toga“.', ['usage' => implode(', ', $usage)]));
        }
        $service->delete($media);

        return back()->with('success', __('Fajl je obrisan.'));
    }

    /** Where is this file referenced? (foreign keys + embedded URLs in content). */
    private function usage(Media $media): array
    {
        $out = [];
        $refs = [
            'articles' => ['cover_media_id', 'članak'], 'categories' => ['image_media_id', 'kategorija'], 'artists' => ['image_media_id', 'izvođač'],
            'albums' => ['cover_media_id', 'album'], 'tracks' => ['cover_media_id', 'pesma'], 'music_facts' => ['media_id', 'zanimljivost'],
            'advertisements' => ['media_id', 'reklama'], 'users' => ['avatar_media_id', 'korisnik'],
        ];
        foreach ($refs as $table => [$col, $label]) {
            if ($n = DB::table($table)->where($col, $media->id)->count()) {
                $out[] = "$label: $n";
            }
        }
        if ($n = DB::table('gallery_media')->where('media_id', $media->id)->count()) {
            $out[] = "galerija: $n";
        }
        $like = '%'.$media->path.'%';
        foreach (['articles' => 'body', 'pages' => 'blocks', 'home_sections' => 'settings', 'site_settings' => 'value'] as $table => $col) {
            if ($n = DB::table($table)->where($col, 'like', $like)->count()) {
                $out[] = "sadržaj ($table): $n";
            }
        }

        return $out;
    }
}
