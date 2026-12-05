@php $lnk = fn ($k) => \App\Services\Legal\LegalPages::url($k); @endphp
<p>Na ovoj stranici je opisano kako ostvarujete svoja prava u vezi sa podacima o ličnosti – šta možete uraditi sami, kako da nam pošaljete zahtev i u kom roku odgovaramo. Šta obrađujemo i zašto, objašnjeno je u @if($u = $lnk('privacy'))<a href="{{ $u }}">Politici privatnosti</a>@else Politici privatnosti{{ '' }}@endif.</p>

<h2 id="rukovalac">Kome se obraćate</h2>
@include('legal.sr._controller')

@if ($L->uses('community'))
<h2 id="sami">Šta možete uraditi sami, odmah</h2>
<ul>
    <li><strong>Pregled i izmena podataka</strong>: Moj nalog → Profil (ime, grad, opis, jezik, javnost profila).</li>
    <li><strong>Preuzimanje svih podataka</strong> (profil, omiljene pesme, komentari, poruke i želje) u JSON formatu: Moj nalog → Lozinka i podaci → „Preuzmi moje podatke“.</li>
    <li><strong>Brisanje naloga</strong>: Moj nalog → Lozinka i podaci → „Obriši nalog“. Brišu se nalog, omiljene pesme i komentari; objavljene poruke i želje ostaju bez veze sa nalogom, a na zahtev ih uklanjamo.</li>
    @if ($L->uses('google_login'))<li><strong>Odvajanje Google naloga</strong>: Moj nalog → Lozinka i podaci → „Odvoji Google nalog“. Pristup sajtu možete opozvati i u podešavanjima svog Google naloga.</li>@endif
    @if ($L->uses('newsletter'))<li><strong>Odjava sa newslettera</strong>: link na dnu svakog emaila.</li>@endif
    <li><strong>Povlačenje pristanka za kolačiće</strong>: dugme „Podešavanja kolačića“ u dnu svake stranice.</li>
</ul>
@endif

<h2 id="zahtev">Kako se podnosi zahtev</h2>
<p>Zahtev za pristup, ispravku, brisanje, ograničenje obrade, prenosivost ili prigovor pošaljite{{ '' }}@if($L->email()) emailom na <a href="mailto:{{ $L->email() }}">{{ $L->email() }}</a>@endif{{ '' }}@if($u = \Illuminate\Support\Facades\Route::has(app()->getLocale().'.contact') ? lroute('contact') : null){{ $L->email() ? ' ili' : '' }} preko <a href="{{ $u }}">kontakt stranice</a>@endif. Navedite:</p>
<ul>
    <li>koje pravo želite da ostvarite;</li>
    <li>email adresu naloga ili ime/nadimak i približno vreme slanja poruke ili želje na koju se zahtev odnosi;</li>
    <li>kako želite da dobijete odgovor.</li>
</ul>
<p>Da bismo zaštitili vaše podatke od tuđih zahteva, možemo tražiti potvrdu identiteta – po pravilu tako što odgovorite sa email adrese naloga. Ne tražimo više podataka nego što je potrebno za proveru.</p>

<h2 id="rokovi">Rokovi i troškovi</h2>
<p>Odgovaramo bez odlaganja, a najkasnije u roku od <strong>30 dana</strong> od prijema zahteva. U složenim slučajevima ili kod većeg broja zahteva rok se može produžiti za još 60 dana, o čemu vas obaveštavamo u prvom roku, uz razloge. Postupanje po zahtevu je besplatno; samo kod očigledno neosnovanih ili preteranih, naročito ponovljenih zahteva, možemo naplatiti nužne administrativne troškove ili odbiti postupanje, uz obrazloženje.</p>

<h2 id="izuzeci">Kada podatke ne možemo odmah obrisati</h2>
<ul>
    <li>kada su potrebni za podnošenje, ostvarivanje ili odbranu pravnog zahteva (na primer, u slučaju prijave zloupotrebe);</li>
    @if (! $L->is('individual'))<li>kada nas zakon obavezuje da ih čuvamo (računovodstvene i poreske isprave);</li>@endif
    <li>u rezervnim kopijama – tamo nestaju kada se kopije zamene novim (čuva se poslednjih {{ $L->backupsKept() }}), a do tada se ne koriste.</li>
</ul>

<h2 id="prituzba">Pritužba nadzornom organu</h2>
<p>Ako niste zadovoljni našim odgovorom, imate pravo da podnesete pritužbu <strong>Povereniku za informacije od javnog značaja i zaštitu podataka o ličnosti</strong> (www.poverenik.rs). Korisnici iz Evropske unije mogu se obratiti i nadzornom organu za zaštitu podataka u državi u kojoj žive ili rade. Pre toga vas molimo da nam se obratite – većinu stvari rešavamo brzo.</p>
