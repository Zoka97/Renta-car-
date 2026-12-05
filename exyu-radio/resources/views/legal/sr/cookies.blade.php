@php $lnk = fn ($k) => \App\Services\Legal\LegalPages::url($k); @endphp
<p>Kolačići su male tekstualne datoteke koje sajt čuva u vašem pregledaču. Neophodne kolačiće koristimo bez pristanka, jer bez njih sajt ne radi (prijava, zaštita formulara, izbor jezika). Sve ostale – analitičke i reklamne – koristimo <strong>samo ako ih prihvatite</strong>. Pristanak možete promeniti ili povući u svakom trenutku dugmetom <strong>„Podešavanja kolačića“</strong> u dnu svake stranice.</p>

<h2 id="neophodni">Neophodni kolačići</h2>
<table>
    <thead><tr><th>Naziv</th><th>Svrha</th><th>Trajanje</th></tr></thead>
    <tbody>
        <tr><td><code>{{ $L->sessionCookie() }}</code></td><td>Sesija: prijava, izabrani jezik, poruke o uspehu i greškama</td><td>{{ $L->sessionMinutes() }} minuta neaktivnosti</td></tr>
        <tr><td><code>XSRF-TOKEN</code></td><td>Zaštita formulara od lažnih zahteva (CSRF)</td><td>{{ $L->sessionMinutes() }} minuta</td></tr>
        @if ($L->uses('community'))<tr><td><code>remember_listener_…</code></td><td>„Zapamti me na ovom uređaju“ – samo ako to izaberete pri prijavi</td><td>do 400 dana ili do odjave</td></tr>@endif
        @if ($L->uses('chart'))<tr><td><code>exyu_voter</code></td><td>Sprečava višestruko glasanje za top listu (nasumični broj, bez ličnih podataka) – postavlja se tek kada glasate</td><td>1 godina</td></tr>@endif
        @if ($L->uses('turnstile'))<tr><td>Cloudflare Turnstile</td><td>Zaštita formulara od botova; može postaviti sopstvene neophodne kolačiće</td><td>prema pravilima Cloudflare-a</td></tr>@endif
        @if ($L->uses('hcaptcha'))<tr><td>hCaptcha</td><td>Zaštita formulara od botova; može postaviti sopstvene neophodne kolačiće</td><td>prema pravilima hCaptcha</td></tr>@endif
    </tbody>
</table>

<h2 id="lokalno">Podaci sačuvani u pregledaču (localStorage)</h2>
<p>Ovo nisu kolačići i ne šalju se serveru – ostaju samo na vašem uređaju:</p>
<table>
    <thead><tr><th>Naziv</th><th>Svrha</th></tr></thead>
    <tbody>
        <tr><td><code>exyu_consent</code></td><td>Vaš izbor o kolačićima</td></tr>
        <tr><td><code>exyu_volume</code>, <code>exyu_muted</code></td><td>Jačina zvuka plejera</td></tr>
    </tbody>
</table>

@if ($L->uses('ga4') || $L->uses('adsense'))
<h2 id="pristanak">Kolačići uz pristanak</h2>
<table>
    <thead><tr><th>Servis</th><th>Kolačići</th><th>Svrha</th><th>Trajanje</th></tr></thead>
    <tbody>
        @if ($L->uses('ga4'))<tr><td>Google Analytics 4</td><td><code>_ga</code>, <code>_ga_…</code></td><td>Statistika poseta (broj posetilaca, stranice, uređaji)</td><td>do 2 godine</td></tr>@endif
        @if ($L->uses('adsense'))<tr><td>Google AdSense</td><td>kolačići Google oglašavanja (npr. <code>__gads</code>, <code>__gpi</code>)</td><td>Prikaz i merenje oglasa</td><td>do 13 meseci, prema pravilima Google-a</td></tr>@endif
    </tbody>
</table>
<p>Ovi servisi se uopšte ne učitavaju dok ne kliknete „Prihvatam sve“. Ako izaberete „Samo neophodni“, sajt radi potpuno isto, samo bez analitike i personalizovanih oglasa. Više o tome kako Google koristi podatke: policies.google.com/technologies/partner-sites.</p>
@else
<h2 id="pristanak">Kolačići uz pristanak</h2>
<p>Trenutno sajt ne koristi analitičke ni reklamne kolačiće. Ako ih uvedemo, učitavaće se samo uz vaš pristanak i biće navedeni na ovoj stranici.</p>
@endif

<h2 id="ugradjeno">Ugrađeni sadržaji</h2>
<p>Video zapisi drugih servisa (YouTube, Vimeo i slični) ugrađuju se u režimu sa smanjenim praćenjem kada servis to omogućava i učitavaju se tek kada ih pokrenete. Tada taj servis može postaviti svoje kolačiće, prema svojim pravilima.</p>

<h2 id="upravljanje">Kako da upravljate kolačićima</h2>
<p>Pored dugmeta „Podešavanja kolačića“, kolačiće možete obrisati ili blokirati u podešavanjima svog pregledača. Ako blokirate neophodne kolačiće, prijava i slanje formulara neće raditi. Više o obradi podataka: @if($u = $lnk('privacy'))<a href="{{ $u }}">Politika privatnosti</a>@else Politika privatnosti{{ '' }}@endif.</p>
