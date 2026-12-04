<?php

namespace App\Http\Controllers\Admin;

use App\Admin\Dashboard;
use App\Admin\GlobalSearch;
use App\Admin\QuickActions;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SavedFilter;
use App\Modules\ModuleRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Premium Admin Control Center: overview, search, preferences, activity, quick actions, help, logs, saved filters. */
class ControlCenterController extends Controller
{
    public function dashboard(Request $request)
    {
        $dashboard = new Dashboard($request->user());

        return view('admin.dashboard.index', ['dashboard' => $dashboard, 'widgets' => $dashboard->available(), 'hidden' => $dashboard->hidden()]);
    }

    public function saveLayout(Request $request)
    {
        $data = $request->validate(['order' => 'array|max:50', 'order.*' => 'string|max:40', 'hidden' => 'array|max:50', 'hidden.*' => 'string|max:40']);
        (new Dashboard($request->user()))->save($data['order'] ?? [], $data['hidden'] ?? []);

        return response()->json(['ok' => true]);
    }

    public function search(Request $request)
    {
        $groups = (new GlobalSearch($request->user()))->run((string) $request->query('q', ''));
        if (trim((string) $request->query('q', '')) === '') {
            $recent = DB::table('admin_recent_pages')->where('user_id', $request->user()->id)->latest('visited_at')->limit(6)->get()
                ->map(fn ($r) => ['title' => $r->title, 'meta' => \Illuminate\Support\Carbon::parse($r->visited_at)->diffForHumans(), 'url' => $r->url])->all();
            if ($recent) {
                array_unshift($groups, ['label' => 'Nedavno posećeno', 'items' => $recent]);
            }
        }

        return response()->json(['groups' => $groups]);
    }

    public function preferences(Request $request)
    {
        $data = $request->validate(['theme' => 'required|in:dark,light,system', 'density' => 'required|in:comfortable,compact', 'scale' => 'required|numeric|min:0.85|max:1.25']);
        $request->user()->setAdminPrefs(['theme' => $data['theme'], 'density' => $data['density'], 'scale' => round((float) $data['scale'], 2)]);

        return response()->json(['ok' => true]);
    }

    public function activity(Request $request)
    {
        $all = $request->user()->hasPermission('audit.view');
        $logs = AuditLog::with('user')
            ->when(! $all, fn ($q) => $q->where('user_id', $request->user()->id))
            ->when($request->query('day'), fn ($q, $d) => $q->whereDate('created_at', $d))
            ->latest('id')->paginate(40)->withQueryString();
        $recent = DB::table('admin_recent_pages')->where('user_id', $request->user()->id)->latest('visited_at')->limit(12)->get();

        return view('admin.control.activity', compact('logs', 'all', 'recent'));
    }

    public function quickActions(Request $request)
    {
        return view('admin.control.quick-actions', ['actions' => QuickActions::for($request->user())]);
    }

    public function comingSoon(string $module, ModuleRegistry $modules)
    {
        $m = $modules->get($module);
        abort_unless($m && $m['status'] === 'coming_soon', 404);

        return view('admin.control.coming-soon', ['m' => $m, 'available' => $m['available'] ?? []]);
    }

    /** Help & Documentation: renders the Markdown documents shipped in /docs. */
    public function help(?string $doc = null)
    {
        $files = collect(glob(base_path('docs/*.md')))->mapWithKeys(fn ($f) => [basename($f, '.md') => $f])->sortKeys();
        $titles = $files->map(fn ($f) => trim(ltrim(strtok((string) file_get_contents($f), "\n"), '# ')));
        $doc ??= $files->has('USER-GUIDE') ? 'USER-GUIDE' : $files->keys()->first();
        abort_unless($doc && $files->has($doc), 404);
        $html = Str::markdown((string) file_get_contents($files[$doc]), ['html_input' => 'escape', 'allow_unsafe_links' => false]);
        // Links between documents ("SECURITY.md#anchor") open in this help viewer; links to files outside docs/ are not served.
        $html = preg_replace_callback('~href="(?:\./|docs/)?([A-Za-z0-9_.-]+)\.md(#[^"]*)?"~', fn ($m) => $files->has($m[1])
            ? 'href="'.e(route('admin.help', $m[1])).($m[2] ?? '').'"'
            : 'href="'.e(route('admin.help')).'"', $html);

        return view('admin.control.help', ['titles' => $titles, 'doc' => $doc, 'html' => $html]);
    }

    /** System Logs: last application errors (storage/logs) and failed queue jobs. */
    public function logs(Request $request)
    {
        abort_unless($request->user()->hasPermission('system.update'), 403);
        $files = collect(glob(storage_path('logs/*.log')))->sortByDesc(fn ($f) => filemtime($f))->values();
        $file = $files->first(fn ($f) => basename($f) === $request->query('file')) ?? $files->first();
        $entries = [];
        if ($file) {
            $size = filesize($file);
            $fh = fopen($file, 'r');
            fseek($fh, max(0, $size - 400_000)); // last ~400 KB
            $chunk = stream_get_contents($fh);
            fclose($fh);
            preg_match_all('/^\[(\d{4}-\d{2}-\d{2}[ T][\d:.+-]+)\] \w+\.(\w+): (.*?)(?=^\[\d{4}-\d{2}-\d{2}|\z)/ms', $chunk, $m, PREG_SET_ORDER);
            foreach (array_reverse($m) as $row) {
                $level = strtolower($row[2]);
                if ($request->query('level') && $request->query('level') !== $level) {
                    continue;
                }
                $lines = explode("\n", trim($row[3]));
                $entries[] = ['time' => $row[1], 'level' => $level, 'message' => Str::limit($lines[0], 400), 'trace' => Str::limit(implode("\n", array_slice($lines, 1, 25)), 4000)];
                if (count($entries) >= 100) {
                    break;
                }
            }
        }
        $failedJobs = DB::table('failed_jobs')->latest('failed_at')->limit(20)->get();

        return view('admin.control.logs', ['files' => $files->map(fn ($f) => basename($f)), 'file' => $file ? basename($file) : null, 'entries' => $entries, 'failedJobs' => $failedJobs]);
    }

    public function storeFilter(Request $request)
    {
        $data = $request->validate(['page' => 'required|string|max:60', 'name' => 'required|string|max:80', 'query' => 'nullable|string|max:2000']);
        parse_str((string) ($data['query'] ?? ''), $query);
        unset($query['page']);
        if (! $query) {
            return back()->with('error', __('Trenutno nije postavljen nijedan filter.'));
        }
        $user = $request->user();
        if (SavedFilter::where('user_id', $user->id)->where('page', $data['page'])->count() >= 20) {
            return back()->with('error', __('Možete sačuvati najviše 20 filtera po stranici.'));
        }
        SavedFilter::create(['user_id' => $user->id, 'page' => $data['page'], 'name' => $data['name'], 'query' => $query]);

        return back()->with('success', __('Filter „:name“ je sačuvan.', ['name' => $data['name']]));
    }

    public function destroyFilter(Request $request, SavedFilter $filter)
    {
        abort_unless($filter->user_id === $request->user()->id, 403);
        $filter->delete();

        return back()->with('success', __('Filter je obrisan.'));
    }
}
