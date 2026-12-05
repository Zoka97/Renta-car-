@php $lnk = fn ($k) => \App\Services\Legal\LegalPages::url($k); @endphp
<p>Ovi uslovi uređuju korišćenje sajta <strong>{{ $L->siteName() }}</strong> – internet radija i muzičkog magazina posvećenog muzici sa prostora bivše Jugoslavije. Korišćenjem sajta prihvatate ove uslove. Ako se sa njima ne slažete, molimo vas da sajt ne koristite.</p>

<h2 id="pruzalac">Pružalac usluge</h2>
@include('legal.sr._controller')
@if (! $L->is('individual'))<p>Podaci o pružaocu usluge objavljuju se u skladu sa Zakonom o elektronskoj trgovini. Potpuni podaci nalaze se u @if($u = $lnk('imprint'))<a href="{{ $u }}">Impresumu</a>@else Impresumu{{ '' }}@endif.</p>@endif

<h2 id="usluga">Šta sajt nudi</h2>
<ul>
    <li>slušanje radio programa uživo preko interneta, besplatno i bez registracije;</li>
    <li>muzički magazin, muzičku arhivu i enciklopediju (izvođači, albumi, pesme, festivali), top liste i retro sadržaje;</li>
    @if ($L->uses('messages') || $L->uses('requests'))<li>slanje poruka, pozdrava, posveta i muzičkih želja;</li>@endif
    @if ($L->uses('community'))<li>nalog slušaoca (omiljene pesme, komentari, pregled sopstvenih poruka i želja);</li>@endif
    @if ($L->uses('newsletter'))<li>newsletter sa novostima.</li>@endif
</ul>
<p>Usluge su besplatne. Trudimo se da program i sajt rade neprekidno, ali ne garantujemo da će uvek biti dostupni bez prekida i grešaka – mogući su tehnički prekidi, održavanje i izmene programa. Zadržavamo pravo da bilo koju funkciju izmenimo, privremeno isključimo ili ukinemo.</p>

<h2 id="nalog">Nalog i ponašanje korisnika</h2>
<p>Za nalog je potrebna tačna email adresa. Odgovorni ste za čuvanje lozinke i za sve što se radi preko vašeg naloga. Nalog je ličan i ne sme se prenositi. Svi sadržaji koje šaljete (poruke, želje, komentari) moraju poštovati @if($u = $lnk('rules'))<a href="{{ $u }}">Pravila korišćenja</a>@else Pravila korišćenja{{ '' }}@endif. Ako se pravila krše, možemo ukloniti sadržaj, privremeno ograničiti ili trajno blokirati nalog. Nalog možete obrisati u svakom trenutku, u podešavanjima naloga.</p>

<h2 id="sadrzaj-korisnika">Sadržaj koji šaljete</h2>
<p>Slanjem poruke, želje ili komentara potvrđujete da ste autor teksta ili da imate pravo da ga podelite, i dajete nam besplatnu, neisključivu dozvolu da ga pročitamo u programu, objavimo na sajtu i na društvenim mrežama radija, uz vaše ime ili nadimak. Dozvola prestaje kada sadržaj uklonimo, na vaš zahtev ili po odluci urednika. Ne obavezujemo se da ćemo objaviti ili emitovati bilo koju poruku ili želju.</p>

<h2 id="autorska-prava">Autorska i srodna prava</h2>
<p>Tekstovi, dizajn, logotip, baze podataka i drugi autorski sadržaji sajta zaštićeni su Zakonom o autorskom i srodnim pravima. Dozvoljeno je deliti linkove i kratke citate uz navođenje izvora i linka; preuzimanje većih delova, kopiranje baza ili ponovno emitovanje programa nije dozvoljeno bez pisane saglasnosti.</p>
<p>Muzička dela i snimci emitovani u programu pripadaju njihovim autorima, izvođačima i proizvođačima. Fotografije se objavljuju samo uz odgovarajuću licencu, uz potpis autora, licence i izvora; omoti albuma se prikazuju isključivo radi informisanja o izdanju. Ako smatrate da neki sadržaj krši vaša prava, javite nam se preko kontakta ili dugmeta „Prijavi sadržaj“ i uklonićemo ga bez odlaganja ako je prijava osnovana.</p>

@if ($L->uses('ai') || $L->uses('ai_moderation'))
<h2 id="ai">Veštačka inteligencija</h2>
<p>Deo tekstova u magazinu i enciklopediji nastaje uz pomoć alata veštačke inteligencije, uvek pod nadzorom i uz proveru urednika, u skladu sa obavezama transparentnosti iz Akta o veštačkoj inteligenciji EU. Na sajtu se ne koriste fotografije koje je napravila veštačka inteligencija. Činjenice proveravamo iz navedenih izvora, ali ako primetite grešku – javite nam i ispravićemo je.</p>
@endif

<h2 id="linkovi">Spoljni linkovi i ugrađeni sadržaji</h2>
<p>Sajt sadrži linkove i ugrađene sadržaje drugih servisa (npr. video zapise, društvene mreže, izvore podataka). Za njihov sadržaj i obradu podataka odgovorni su ti servisi i njihova pravila. Ugrađeni video se učitava tek kada ga pokrenete.</p>

@if ($L->uses('advertising'))
<h2 id="oglasi">Oglašavanje</h2>
<p>Oglasi i sponzorisani sadržaji su jasno označeni. Za tačnost oglasa odgovara oglašivač. Uslovi oglašavanja dogovaraju se posebno.@if($u = \App\Services\Legal\LegalPages::url('imprint')) Kontakt za oglašavanje je u <a href="{{ $u }}">Impresumu</a>.@endif</p>
@endif

<h2 id="odgovornost">Ograničenje odgovornosti</h2>
<p>Sadržaje objavljujemo u dobroj veri i sa pažnjom, ali ne odgovaramo za štetu nastalu usled privremene nedostupnosti sajta, tehničkih grešaka, sadržaja koji šalju korisnici ili sadržaja spoljnih sajtova, osim kada je šteta prouzrokovana namerno ili krajnjom nepažnjom. Ništa u ovim uslovima ne ograničava prava koja vam pripadaju po propisima o zaštiti potrošača.</p>

<h2 id="pravo">Merodavno pravo i sporovi</h2>
<p>Na ove uslove primenjuje se pravo Republike Srbije. Sporove ćemo pokušati da rešimo dogovorom – pišite nam. Ako to ne uspe, nadležan je stvarno nadležni sud u Republici Srbiji, pri čemu korisnici iz Evropske unije zadržavaju zaštitu koju im pružaju obavezni propisi njihove države.</p>

<h2 id="izmene">Izmene uslova</h2>
<p>Uslove možemo menjati, a važeća verzija je uvek na ovoj stranici, uz datum od kada važi. Nastavkom korišćenja sajta posle izmene prihvatate izmenjene uslove.</p>
