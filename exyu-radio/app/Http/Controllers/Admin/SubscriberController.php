<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscriber;
use Illuminate\Http\Request;

class SubscriberController extends Controller
{
    public const STATUSES = ['pending' => 'Čeka potvrdu', 'confirmed' => 'Potvrđen', 'unsubscribed' => 'Odjavljen'];

    private function query(Request $request)
    {
        return Subscriber::query()
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when(trim((string) $request->query('q')), fn ($q, $t) => $q->where(fn ($w) => $w->where('email', 'like', "%$t%")->orWhere('name', 'like', "%$t%")));
    }

    public function index(Request $request)
    {
        return view('admin.subscribers.index', [
            'subscribers' => $this->query($request)->latest()->paginate(50)->withQueryString(),
            'statuses' => self::STATUSES,
            'counts' => Subscriber::selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function export(Request $request)
    {
        $rows = $this->query($request)->where('status', $request->query('status', 'confirmed'))->orderBy('id')->get();
        $name = 'exyu-newsletter-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['email', 'ime', 'jezik', 'status', 'potvrđeno']);
            foreach ($rows as $r) {
                // Prefix formula-like values to prevent CSV injection in spreadsheet apps.
                $safe = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : $v;
                fputcsv($out, [$safe($r->email), $safe($r->name), $r->locale, $r->status, $r->confirmed_at?->format('Y-m-d H:i')]);
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function destroy(Subscriber $subscriber)
    {
        $subscriber->delete();

        return back()->with('success', __('Pretplatnik je obrisan.'));
    }
}
