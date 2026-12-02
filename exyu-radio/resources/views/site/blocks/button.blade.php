@if (!empty($data['url']) && !empty($data['label']))
<div class="{{ $wide ? 'container-x' : '' }} my-8 {{ ($data['align'] ?? 'left') === 'center' ? 'text-center' : '' }}">
    <a href="{{ $data['url'] }}" class="btn {{ ($data['style'] ?? 'accent') === 'ghost' ? 'btn-ghost' : 'btn-accent' }}" @if(\Illuminate\Support\Str::startsWith($data['url'], ['http://', 'https://']) && ! \Illuminate\Support\Str::startsWith($data['url'], url('/'))) target="_blank" rel="noopener" @endif>{{ $data['label'] }}</a>
</div>
@endif
