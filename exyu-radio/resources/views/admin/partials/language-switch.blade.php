{{-- Control Center language (independent of the public site language) --}}
<form method="POST" action="{{ route('admin.language') }}" class="{{ $class ?? 'flex gap-1' }}" aria-label="{{ __('Jezik administracije') }}">
    @csrf
    @foreach (config('exyu.admin_locales') as $code => $name)
        <button name="locale" value="{{ $code }}" lang="{{ $code }}" class="rounded-md border px-2 py-1.5 text-xs {{ app()->getLocale() === $code ? 'border-accent text-accent' : 'border-line' }}" @if (app()->getLocale() === $code) aria-current="true" @endif>{{ $name }}</button>
    @endforeach
</form>
