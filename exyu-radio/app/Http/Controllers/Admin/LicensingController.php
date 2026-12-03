<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\LicenseEvent;
use App\Services\Licensing\Issuer;
use App\Services\Licensing\LicenseClient;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Licensing Manager (owner only): issue and manage licences for installations of the CMS. */
class LicensingController extends Controller
{
    public function index(Request $request, Issuer $issuer, LicenseClient $client)
    {
        $state = (string) $request->query('state');
        $q = License::query()->withCount(['activations as active_installs' => fn ($w) => $w->where('status', 'active')])
            ->when(trim((string) $request->query('q')), fn ($w, $t) => $w->where(fn ($x) => $x->where('customer', 'like', "%$t%")->orWhere('domain', 'like', "%$t%")->orWhere('key_hint', 'like', '%'.strtoupper($t).'%')))
            ->when($state === 'active', fn ($w) => $w->where('status', 'active')->where(fn ($x) => $x->whereNull('expires_at')->orWhereDate('expires_at', '>=', now()))->whereDate('starts_at', '<=', now()))
            ->when($state === 'expired', fn ($w) => $w->where('status', 'active')->whereDate('expires_at', '<', now()))
            ->when(in_array($state, ['suspended', 'revoked'], true), fn ($w) => $w->where('status', $state))
            ->latest('id');
        $all = License::get(['id', 'status', 'starts_at', 'expires_at']);

        return view('admin.licensing.index', [
            'licenses' => $q->paginate(30)->withQueryString(), 'issuer' => $issuer, 'client' => $client,
            'counts' => $all->countBy(fn ($l) => $l->state())->all() + ['all' => $all->count()],
            'publicKey' => $issuer->exists() ? $issuer->publicKey() : null,
        ]);
    }

    public function events(Request $request)
    {
        $events = LicenseEvent::with('license:id,customer,key_hint', 'user:id,name')
            ->when($request->query('event'), fn ($w, $e) => $w->where('event', $e))
            ->when($request->query('result') === 'fail', fn ($w) => $w->where('success', false))
            ->latest('id')->paginate(50)->withQueryString();

        return view('admin.licensing.events', ['events' => $events]);
    }

    public function initIssuer(LicenseClient $client, Issuer $issuer)
    {
        abort_unless($client->canBecomeIssuer(), 403, __('Ovaj paket ima ugrađen licencni server – Licensing Manager se ne može pokrenuti ovde.'));
        $issuer->init();
        $issuer->event(null, 'issuer_created', true, null, null, null, sr_text('Pokrenut Licensing Manager (novi ključ izdavača)'));
        Audit::log('licensing_issuer_created', null, sr_text('Licensing Manager pokrenut'));

        return back()->with('success', __('Licensing Manager je pokrenut. Odmah preuzmite rezervnu kopiju ključa izdavača i čuvajte je van servera.'));
    }

    public function exportIssuer(Request $request, Issuer $issuer)
    {
        $request->validate(['password' => 'required|current_password']);
        Audit::log('licensing_issuer_exported', null, sr_text('Preuzeta rezervna kopija ključa izdavača'));

        return response($issuer->export()."\n", 200, [
            'Content-Type' => 'text/plain', 'Content-Disposition' => 'attachment; filename="exyu-issuer-key-'.now()->format('Ymd').'.txt"', 'Cache-Control' => 'no-store',
        ]);
    }

    private function rules(): array
    {
        return [
            'customer' => 'required|string|max:150', 'customer_email' => 'nullable|email|max:190',
            'domain' => ['nullable', 'string', 'max:190', 'regex:/^(https?:\/\/)?(www\.)?[a-z0-9.-]+\.[a-z]{2,}\/?$/i'],
            'starts_at' => 'required|date', 'duration' => ['required', Rule::in(['1', '3', '6', '12', '24', '36', 'perpetual', 'custom'])],
            'expires_at' => 'nullable|required_if:duration,custom|date|after_or_equal:starts_at', 'notes' => 'nullable|string|max:2000',
        ];
    }

    private function expiry(array $d): ?string
    {
        return match ($d['duration']) {
            'perpetual' => null,
            'custom' => $d['expires_at'],
            default => \Illuminate\Support\Carbon::parse($d['starts_at'])->addMonthsNoOverflow((int) $d['duration'])->subDay()->toDateString(),
        };
    }

    public function store(Request $request, Issuer $issuer)
    {
        abort_unless($issuer->exists(), 409, __('Prvo pokrenite Licensing Manager.'));
        $d = $request->validate($this->rules());
        [$license, $key] = $issuer->generate(['customer' => $d['customer'], 'customer_email' => $d['customer_email'] ?? null, 'domain' => $d['domain'] ?? null,
            'starts_at' => $d['starts_at'], 'expires_at' => $this->expiry($d), 'notes' => $d['notes'] ?? null], $request->user());
        Audit::log('license_generated', $license, sr_text('Licenca …:key_hint za :customer', ['key_hint' => $license->key_hint, 'customer' => $license->customer]));

        return redirect()->route('admin.licensing.show', $license)->with('license_key', $key)
            ->with('success', __('Licenca je izdata. Ključ je prikazan samo sada – pošaljite ga kupcu bezbednim kanalom.'));
    }

    public function show(License $license)
    {
        return view('admin.licensing.show', ['license' => $license->load('activations'), 'events' => $license->events()->with('user:id,name')->limit(100)->get()]);
    }

    public function update(Request $request, License $license, Issuer $issuer)
    {
        $d = $request->validate([
            'customer' => 'required|string|max:150', 'customer_email' => 'nullable|email|max:190',
            'domain' => ['nullable', 'string', 'max:190', 'regex:/^(https?:\/\/)?(www\.)?[a-z0-9.-]+\.[a-z]{2,}\/?$/i'],
            'starts_at' => 'required|date', 'expires_at' => 'nullable|date|after_or_equal:starts_at', 'notes' => 'nullable|string|max:2000',
        ]);
        $d['domain'] = Issuer::normalizeDomain($d['domain'] ?? null);
        $license->update($d);
        $issuer->event($license, 'updated', true, null, null, null, sr_text('Domen: :license, važi do: :license2', ['license' => ($license->domain ?: 'bilo koji'), 'license2' => ($license->expires_at?->format('d.m.Y') ?: 'neograničeno')]));
        Audit::log('license_updated', $license, sr_text('Licenca …:key_hint izmenjena', ['key_hint' => $license->key_hint]));

        return back()->with('success', __('Licenca je sačuvana. Instalacija dobija izmene pri sledećoj proveri (najkasnije za 24 h).'));
    }

    public function action(Request $request, License $license, Issuer $issuer)
    {
        $action = $request->validate(['action' => 'required|in:suspend,reactivate,revoke,allow_transfer,cancel_transfer,release'])['action'];
        if ($action === 'revoke') {
            $request->validate(['password' => 'required|current_password']);
        }
        abort_if($license->status === 'revoked' && $action !== 'release', 422, __('Opozvana licenca se ne može menjati.'));
        $msg = match ($action) {
            'suspend' => tap('Licenca je deaktivirana.', fn () => $license->update(['status' => 'suspended'])),
            'reactivate' => tap('Licenca je ponovo aktivna.', fn () => $license->update(['status' => 'active'])),
            'revoke' => tap('Licenca je trajno opozvana.', fn () => $license->update(['status' => 'revoked', 'transfer_allowed' => false])),
            'allow_transfer' => tap('Prenos je odobren: sledeća aktivacija sa nove instalacije preuzima licencu.', fn () => $license->update(['transfer_allowed' => true])),
            'cancel_transfer' => tap('Odobrenje prenosa je povučeno.', fn () => $license->update(['transfer_allowed' => false])),
            'release' => tap('Instalacija je oslobođena – licenca se može aktivirati na drugoj instalaciji.', fn () => $license->activations()->where('status', 'active')->update(['status' => 'released', 'released_at' => now()])),
        };
        $issuer->event($license, ['suspend' => 'suspended', 'reactivate' => 'reactivated', 'revoke' => 'revoked', 'allow_transfer' => 'transfer_allowed', 'cancel_transfer' => 'updated', 'release' => 'released'][$action], true, null, null, null, $msg);
        Audit::log('license_'.$action, $license, sr_text('Licenca …:key_hint: :msg', ['key_hint' => $license->key_hint, 'msg' => $msg]));

        return back()->with('success', __(':msg Instalacija to vidi pri sledećoj proveri (najkasnije za 24 h).', ['msg' => __($msg)]));
    }

    public function reveal(Request $request, License $license, Issuer $issuer)
    {
        $request->validate(['password' => 'required|current_password']);
        $issuer->event($license, 'key_revealed', true, null, null, null, sr_text('Ključ prikazan vlasniku'));

        return back()->with('license_key', $issuer->revealKey($license));
    }
}
