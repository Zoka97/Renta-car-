@php $lnk = fn ($k) => \App\Services\Legal\LegalPages::url($k); @endphp
<p>{{ $L->siteName() }} je mesto za ljubitelje muzike sa prostora bivše Jugoslavije, svih generacija i sa svih strana. Ova pravila važe za sve što slušaoci šalju: poruke, pozdrave, posvete, muzičke želje, komentare i profile. Dopunjuju @if($u = $lnk('terms'))<a href="{{ $u }}">Uslove korišćenja</a>@else Uslove korišćenja{{ '' }}@endif.</p>

<h2 id="duh">Ukratko</h2>
<p>Pišite onako kako biste govorili u studiju, uživo: sa poštovanjem prema drugima, o muzici i ljudima koje volite. Kritika je dobrodošla, uvrede nisu.</p>

<h2 id="zabranjeno">Šta nije dozvoljeno</h2>
<ul>
    <li>govor mržnje i diskriminacija po osnovu nacionalne, verske, rasne ili etničke pripadnosti, pola, seksualne orijentacije, invaliditeta ili bilo kog drugog ličnog svojstva;</li>
    <li>pozivanje na nasilje, pretnje, uznemiravanje i progon drugih osoba;</li>
    <li>uvrede, psovke upućene drugima i vulgarni sadržaj;</li>
    <li>objavljivanje tuđih ličnih podataka (telefon, adresa, email, fotografije) bez saglasnosti te osobe;</li>
    <li>lažno predstavljanje kao druga osoba, kao radio ili njegovi saradnici;</li>
    <li>reklame, spam, linkovi ka sumnjivim sajtovima i prikupljanje glasova ili podataka;</li>
    <li>sadržaj koji krši autorska prava ili drugi sadržaj zabranjen zakonom;</li>
    <li>politička propaganda i pozivi na glasanje – ovo je muzički radio.</li>
</ul>

<h2 id="moderacija">Kako moderiramo</h2>
<ul>
    <li>Poruke i želje{{ setting('community.comments_premoderate', true) ? ', kao i komentari,' : '' }} se pre objavljivanja pregledaju. Odluku o objavljivanju donosi urednik i nismo obavezni da objavimo svaku poruku.</li>
    @if ($L->uses('ai_moderation'))<li>Pri pregledu pomaže automatski sistem (pravila i veštačka inteligencija) koji prepoznaje spam, uvrede i pretnje. Sporne slučajeve uvek odlučuje čovek.</li>@endif
    <li>Sadržaj koji krši pravila uklanjamo. Kod ponovljenih ili teških kršenja nalog može biti privremeno ograničen ili trajno blokiran, a slanje sa određene adrese onemogućeno.</li>
    <li>Na zahtev autora sadržaja, odnosno vlasnika naloga, dostavljamo obrazloženje odluke o uklanjanju ili blokadi.</li>
</ul>

@if ($L->uses('reports'))
<h2 id="prijava">Prijava nedozvoljenog sadržaja</h2>
<p>Pored svakog komentara i objavljene poruke nalazi se dugme <strong>„Prijavi sadržaj“</strong>. Izaberite razlog i, po želji, opišite problem i ostavite email ako želite odgovor. Prijava je moguća i bez naloga. Prijave razmatramo u najkraćem roku, savesno i nepristrasno, a sadržaj koji je očigledno nezakonit uklanjamo bez odlaganja. U skladu sa Aktom o digitalnim uslugama EU (Uredba (EU) 2022/2065), prijaviocu koji je ostavio email šaljemo obaveštenje o odluci.</p>
@endif

<h2 id="zalba">Prigovor na odluku</h2>
<p>Ako smatrate da je vaš sadržaj uklonjen ili nalog blokiran greškom, pišite nam u roku od 6 meseci od odluke{{ '' }}@if($L->email()) na <a href="mailto:{{ $L->email() }}">{{ $L->email() }}</a>@endif, uz opis. Prigovor razmatra osoba koja nije donela prvu odluku, kada je to moguće, i odgovaramo vam sa obrazloženjem.</p>

<h2 id="odgovornost">Odgovornost za sadržaj</h2>
<p>Za sadržaj poruka, želja i komentara odgovara njihov autor. Objavljeni sadržaji slušalaca ne predstavljaju stavove redakcije.</p>
