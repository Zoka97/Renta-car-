@php $lnk = fn ($k) => \App\Services\Legal\LegalPages::url($k); @endphp
<p>Ova politika objašnjava koje podatke o ličnosti obrađujemo kada koristite sajt, zašto, koliko dugo ih čuvamo i koja prava imate. Usklađena je sa <strong>Zakonom o zaštiti podataka o ličnosti</strong> Republike Srbije („Službeni glasnik RS“, br. 87/2018, u daljem tekstu: ZZPL) i <strong>Opštom uredbom o zaštiti podataka EU</strong> (Uredba (EU) 2016/679, GDPR), koja se primenjuje na posetioce iz Evropske unije.</p>

<h2 id="rukovalac">Ko obrađuje vaše podatke</h2>
@include('legal.sr._controller')

<h2 id="podaci">Koje podatke obrađujemo i zašto</h2>
<p>Prikupljamo samo ono što je potrebno za rad funkcije koju koristite. Slušanje radija i čitanje sajta ne zahtevaju nikakve lične podatke.</p>
<table>
    <thead><tr><th>Svrha</th><th>Podaci</th><th>Pravni osnov</th></tr></thead>
    <tbody>
        <tr><td>Bezbednost sajta i zaštita od zloupotrebe (ograničenje broja slanja, blokada napada, bezbednosni dnevnik)</td><td>IP adresa – u bazi samo kao jednosmerni heš; tip pregledača; vreme pristupa</td><td>Legitimni interes (zaštita sajta i korisnika)</td></tr>
        <tr><td>Interna statistika poseta</td><td>Anonimni zbirni podaci (stranica, datum, država, vrsta uređaja), bez kolačića</td><td>Legitimni interes</td></tr>
        @if ($L->uses('messages'))<tr><td>Poruke, pozdravi i posvete u programu i na sajtu</td><td>Ime ili nadimak, opciono grad i država, tekst poruke</td><td>Pristanak (označavanjem saglasnosti na formularu)</td></tr>@endif
        @if ($L->uses('requests'))<tr><td>Muzičke želje</td><td>Ime ili nadimak, opciono grad i država, izvođač i pesma, posveta</td><td>Pristanak</td></tr>@endif
        @if ($L->uses('community'))<tr><td>Nalog slušaoca (omiljene pesme, komentari, istorija poruka i želja)</td><td>Ime ili nadimak, email adresa, lozinka (samo kao heš), opciono grad, opis i jezik; datum prihvatanja pravila</td><td>Izvršenje ugovora o korišćenju naloga (vaša registracija)</td></tr>@endif
        @if ($L->uses('google_login'))<tr><td>Prijava i registracija preko Google naloga</td><td>Od Google-a dobijamo samo ime, email adresu i potvrdu da je email proveren, kao i jedinstveni Google ID naloga. Lozinku Google naloga nikada ne vidimo.</td><td>Izvršenje ugovora; vi birate ovaj način prijave</td></tr>@endif
        @if ($L->uses('comments'))<tr><td>Komentari na članke</td><td>Tekst komentara, ime sa naloga, vreme</td><td>Izvršenje ugovora (pravila zajednice)</td></tr>@endif
        @if ($L->uses('newsletter'))<tr><td>Newsletter</td><td>Email adresa, jezik, vreme prijave i potvrde</td><td>Pristanak (dvostruka potvrda emailom); odjava je moguća u svakom emailu</td></tr>@endif
        <tr><td>Kontakt formular i prepiska</td><td>Ime, email adresa, tekst poruke</td><td>Pristanak; legitimni interes da odgovorimo</td></tr>
        @if ($L->uses('reports'))<tr><td>Prijave nedozvoljenog sadržaja</td><td>Razlog prijave, opis, opciono email adresa prijavioca</td><td>Legitimni interes; obaveze iz Akta o digitalnim uslugama EU (DSA)</td></tr>@endif
        @if ($L->uses('ga4'))<tr><td>Analitika Google Analytics 4</td><td>Identifikatori kolačića, podaci o poseti i uređaju</td><td>Pristanak (kolačići) – učitava se tek kada prihvatite</td></tr>@endif
        @if ($L->uses('adsense'))<tr><td>Oglasi Google AdSense</td><td>Identifikatori kolačića i podaci o poseti za prikaz i merenje oglasa</td><td>Pristanak (kolačići) – učitava se tek kada prihvatite</td></tr>@endif
        @if ($L->uses('advertising'))<tr><td>Saradnja sa oglašivačima</td><td>Ime, email i telefon kontakt osobe oglašivača</td><td>Izvršenje ugovora{{ $L->is('individual') ? '' : '; zakonske obaveze (računovodstvo i porezi)' }}</td></tr>@endif
        <tr><td>Rezervne kopije (backup)</td><td>Kopija baze podataka</td><td>Legitimni interes (oporavak od kvara ili napada)</td></tr>
    </tbody>
</table>
<p>Ne prodajemo podatke, ne pravimo profile za tuđe potrebe i ne koristimo vaše podatke za oglašavanje bez vašeg pristanka. Ako nam ne date podatke koji su obavezni za neku funkciju (na primer email za nalog), tu funkciju ne možete koristiti – ostatak sajta radi normalno.</p>

@if ($L->uses('ai_moderation') || $L->uses('ai'))
<h2 id="ai">Automatska obrada i veštačka inteligencija</h2>
@if ($L->uses('ai_moderation'))<p>Poruke i muzičke želje koje čekaju objavljivanje može prvo da pregleda sistem za automatsku moderaciju (pravila protiv spama i model veštačke inteligencije) kako bi se brže prepoznale uvrede, pretnje, spam i reklame. Pri tome se šalje samo tekst poruke, ime ili nadimak i grad – nikada email ili IP adresa. Konačnu odluku o spornim porukama donosi čovek (moderator), a odluku sistema možete osporiti preko kontakta. Ne donosimo odluke koje proizvode pravne posledice po vas isključivo automatski.</p>@endif
@if ($L->uses('ai'))<p>Deo tekstova u magazinu nastaje uz pomoć alata veštačke inteligencije i pre objavljivanja ga pregleda urednik. Za to se ne koriste podaci o ličnosti slušalaca.</p>@endif
@endif

<h2 id="primaoci">Kome se podaci dostavljaju</h2>
<p>Podatke vidi samo rukovalac i, kada je potrebno, administratori i moderatori sajta, koji su obavezni na poverljivost. Koristimo sledeće obrađivače, koji podatke obrađuju samo po našem nalogu:</p>
<ul>
    <li><strong>Hosting</strong>{{ $L->hosting() ? ' – '.$L->hosting() : '' }}: server na kome rade sajt, baza i rezervne kopije.</li>
    @if ($L->uses('smtp'))<li><strong>Servis za slanje emaila</strong>: za potvrdu naloga, obnovu lozinke, newsletter i odgovore.</li>@endif
    @if ($L->uses('google_login') || $L->uses('ga4') || $L->uses('adsense'))<li><strong>Google</strong> (Google Ireland Limited za EU, odnosno Google LLC, SAD): @php $g = array_filter([$L->uses('google_login') ? 'prijava preko Google naloga' : null, $L->uses('ga4') ? 'Google Analytics – samo uz pristanak' : null, $L->uses('adsense') ? 'Google AdSense – samo uz pristanak' : null]); @endphp {{ implode('; ', $g) }}.</li>@endif
    @if ($L->uses('turnstile'))<li><strong>Cloudflare Turnstile</strong> (Cloudflare, Inc., SAD): zaštita formulara od botova.</li>@endif
    @if ($L->uses('hcaptcha'))<li><strong>hCaptcha</strong> (Intuition Machines, Inc., SAD): zaštita formulara od botova.</li>@endif
    @if ($L->uses('ai_moderation') || $L->uses('ai'))<li><strong>Pružalac usluge veštačke inteligencije</strong> (Anthropic PBC, SAD): pregled teksta poruka i želja (bez emaila i IP adrese) i pomoć pri pisanju tekstova.</li>@endif
    <li><strong>Streaming server</strong>: kada slušate radio, vaš uređaj se direktno povezuje sa serverom za emitovanje, koji radi tehničke zapise (IP adresa, vreme) radi emitovanja i zbirne statistike slušanosti.</li>
</ul>
<p>Podatke možemo dostaviti državnim organima samo kada to nalaže zakon, na osnovu pisanog zahteva nadležnog organa.</p>

<h2 id="prenos">Prenos podataka van Srbije i EU</h2>
<p>Pojedini obrađivači navedeni iznad nalaze se ili obrađuju podatke u Sjedinjenim Američkim Državama. Prenos se vrši samo uz odgovarajuće mere zaštite u skladu sa ZZPL i GDPR – standardnim ugovornim klauzulama, odnosno EU–SAD okvirom za privatnost podataka (Data Privacy Framework) kod pružalaca koji su u njega uključeni. Na zahtev vam dostavljamo informaciju o meri zaštite za konkretan prenos.</p>

<h2 id="cuvanje">Koliko dugo čuvamo podatke</h2>
<ul>
    <li>Heš IP adrese uz poruke, želje, komentare, prijave na newsletter i kontakt poruke: <strong>{{ $L->retentionDays() }} dana</strong>, posle toga se automatski briše.</li>
    <li>Bezbednosni dnevnik: najmanje 90 dana, najduže {{ max($L->retentionDays(), 90) }} dana.</li>
    @if ($L->uses('community'))<li>Nalog slušaoca: dok ga ne obrišete (to možete sami, u nalogu). Nalog čija email adresa nije potvrđena briše se automatski posle 30 dana.</li>@endif
    @if ($L->uses('messages') || $L->uses('requests'))<li>Objavljene poruke i želje ostaju u arhivi programa dok ne zatražite njihovo uklanjanje ili dok ih urednik ne ukloni.</li>@endif
    @if ($L->uses('newsletter'))<li>Newsletter: do odjave; posle odjave čuvamo samo podatak da ste odjavljeni, da vam ne bismo slali poruke.</li>@endif
    <li>Kontakt poruke: dok je potrebno za odgovor i eventualnu dalju prepisku, a zatim ih brišemo.</li>
    <li>Rezervne kopije: čuva se poslednjih {{ $L->backupsKept() }} kopija; obrisani podaci nestaju iz rezervnih kopija kada se one zamene novim.</li>
    @if (! $L->is('individual'))<li>Podaci koje moramo čuvati po propisima o računovodstvu i porezima (npr. ugovori sa oglašivačima): rokom koji propisuje zakon.</li>@endif
</ul>

<h2 id="prava">Vaša prava</h2>
<p>U skladu sa ZZPL i GDPR imate pravo da:</p>
<ul>
    <li>dobijete informaciju da li obrađujemo vaše podatke i <strong>pristup</strong> tim podacima;</li>
    <li>zahtevate <strong>ispravku</strong> netačnih i dopunu nepotpunih podataka;</li>
    <li>zahtevate <strong>brisanje</strong> podataka („pravo na zaborav“);</li>
    <li>zahtevate <strong>ograničenje</strong> obrade;</li>
    <li>dobijete svoje podatke u strukturisanom, mašinski čitljivom obliku (<strong>prenosivost</strong>)@if($L->uses('community')) – u nalogu je dugme „Preuzmi moje podatke“@endif;</li>
    <li>uložite <strong>prigovor</strong> na obradu zasnovanu na legitimnom interesu;</li>
    <li><strong>povučete pristanak</strong> u svakom trenutku, bez uticaja na zakonitost obrade pre povlačenja (kolačići: dugme „Podešavanja kolačića“ u dnu svake stranice; newsletter: link za odjavu);</li>
    <li>ne budete predmet odluke zasnovane isključivo na automatizovanoj obradi.</li>
</ul>
<p>Kako se podnosi zahtev i u kom roku odgovaramo opisano je na stranici @if($u = $lnk('data'))<a href="{{ $u }}">Obrada podataka</a>@else „Obrada podataka“@endif.</p>
<p>Ako smatrate da obrada nije zakonita, imate pravo da podnesete pritužbu <strong>Povereniku za informacije od javnog značaja i zaštitu podataka o ličnosti</strong> (www.poverenik.rs), a ako živite u Evropskoj uniji – i nadzornom organu za zaštitu podataka u svojoj državi.</p>

<h2 id="deca">Maloletni korisnici</h2>
<p>Nalog, komentari, poruke i newsletter nisu namenjeni deci mlađoj od 15 godina. Za mlađe od 15 godina potrebna je saglasnost roditelja, odnosno staratelja. Za korisnike iz EU važi starosna granica koju propisuje njihova država (od 13 do 16 godina). Ako saznamo da smo bez takve saglasnosti primili podatke deteta, brišemo ih.</p>

<h2 id="kolacici">Kolačići</h2>
<p>Neophodni kolačići se koriste bez pristanka, a analitički i reklamni samo ako ih prihvatite. Detaljan spisak: @if($u = $lnk('cookies'))<a href="{{ $u }}">Kolačići</a>@else stranica „Kolačići“@endif.</p>

<h2 id="zastita">Zaštita podataka</h2>
<p>Sajt radi isključivo preko šifrovane veze (HTTPS). Lozinke se čuvaju samo kao jednosmerni heš, tajni ključevi spoljnih servisa su šifrovani, IP adrese se ne čuvaju u izvornom obliku, administratorski pristup je ograničen ulogama i dozvolama i podržava dvofaktorsku proveru, a svaka izmena u administraciji se beleži. U slučaju povrede podataka koja može ugroziti vaša prava, obavestićemo Poverenika i vas u rokovima propisanim zakonom.</p>

<h2 id="izmene">Izmene politike</h2>
<p>O bitnim izmenama obaveštavamo na ovoj stranici, uz datum od kada važe{{ '' }}@if($L->uses('community')), a vlasnike naloga i emailom{{ '' }}@endif. Važeća verzija je uvek objavljena na ovoj adresi.</p>
