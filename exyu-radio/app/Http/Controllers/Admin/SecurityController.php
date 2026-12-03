<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlockedIp;
use App\Models\SecurityLog;
use App\Support\SecurityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SecurityController extends Controller
{
    public function index(Request $request)
    {
        $logs = SecurityLog::with('user')
            ->when($request->query('event'), fn ($q, $e) => $q->where('event', $e))
            ->when($request->query('level'), fn ($q, $l) => $q->where('level', $l))
            ->when(trim((string) $request->query('ip')), fn ($q, $ip) => $q->where('ip', $ip))
            ->latest('id')->paginate(50)->withQueryString();

        $suspicious = SecurityLog::select('ip', DB::raw('COUNT(*) c'), DB::raw('MAX(created_at) last'), DB::raw('MAX(email) email'))
            ->whereIn('event', ['login_failed', '2fa_failed', 'captcha_failed', 'blocked_request'])
            ->where('created_at', '>=', now()->subDays(7))
            ->groupBy('ip')->having('c', '>=', 3)->orderByDesc('c')->limit(20)->get();

        return view('admin.security.index', [
            'logs' => $logs, 'suspicious' => $suspicious, 'events' => SecurityLog::EVENTS,
            'blocked' => BlockedIp::latest()->get(),
            'checks' => [
                'HTTPS' => request()->isSecure() || str_starts_with(config('app.url'), 'https://'),
                'APP_DEBUG isključen' => ! config('app.debug'),
                'APP_ENV=production' => app()->environment('production'),
                'Obavezna 2FA' => (bool) setting('security.enforce_2fa', true),
                'Argon2id lozinke' => config('hashing.driver') === 'argon2id',
                'Instalacija zaključana' => \App\Support\Installer::isInstalled(),
            ],
        ]);
    }

    public function block(Request $request)
    {
        $data = $request->validate(['ip' => 'required|ip', 'reason' => 'nullable|string|max:255', 'hours' => 'nullable|integer|min:1|max:87600']);
        if ($data['ip'] === $request->ip()) {
            return back()->with('error', __('Ne možete blokirati sopstvenu IP adresu.'));
        }
        BlockedIp::updateOrCreate(['ip' => $data['ip']], ['reason' => $data['reason'] ?? 'Ručno blokirano', 'expires_at' => ! empty($data['hours']) ? now()->addHours((int) $data['hours']) : null, 'created_by' => auth()->id()]);
        SecurityLogger::log('ip_blocked', 'warning', auth()->id(), null, ['blocked_ip' => $data['ip']]);

        return back()->with('success', __('IP adresa je blokirana.'));
    }

    public function unblock(BlockedIp $blocked)
    {
        $blocked->delete();

        return back()->with('success', __('Blokada je uklonjena.'));
    }
}
