@php $tag = in_array($data['level'] ?? 'h2', ['h2', 'h3', 'h4']) ? $data['level'] : 'h2'; @endphp
<div class="{{ $wide ? 'container-x' : '' }} mt-10 mb-4">
    <{{ $tag }} class="font-display {{ $tag === 'h2' ? 'text-5xl' : ($tag === 'h3' ? 'text-4xl' : 'text-3xl') }} leading-none text-cream" @if(!empty($data['anchor'])) id="{{ \Illuminate\Support\Str::slug($data['anchor']) }}" @endif>{{ $data['text'] ?? '' }}</{{ $tag }}>
</div>
