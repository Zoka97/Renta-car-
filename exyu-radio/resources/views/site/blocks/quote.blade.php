<blockquote class="{{ $wide ? 'container-x max-w-4xl' : '' }} my-10 border-l-4 border-accent pl-6">
    <p class="font-display text-4xl leading-tight text-cream">“{{ $data['text'] ?? '' }}”</p>
    @if (!empty($data['author']))<footer class="panel-label mt-3">— {{ $data['author'] }}</footer>@endif
</blockquote>
