<div class="sm:col-span-2 rounded-lg border border-line p-4 text-sm">
    @if ($item)
        @php $n = $item->tracks()->count(); @endphp
        <p><strong>{{ $n }}</strong> pesama trenutno ispunjava pravilo ({{ $item->describe() }}).</p>
        @if (! $n)<p class="mt-1 text-gold">Kategorija je prazna – generator će ovu poziciju prijaviti kao praznu i neće je popuniti drugom muzikom.</p>@endif
    @endif
    <p class="mt-1 text-xs text-muted">U rotaciju ulaze samo pesme sa potvrđenim pravom emitovanja (Muzička arhiva › Pesme › „Pravo emitovanja: potvrđeno“) kojima pravo nije isteklo. Godina se računa po godini izdanja pesme.</p>
</div>
