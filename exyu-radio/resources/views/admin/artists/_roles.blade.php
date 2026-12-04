@php $current = $item ? $item->roleList() : (array) old('roles', []); @endphp
<div class="sm:col-span-2">
    <span class="a-label">{{ __('Uloge (za kategorije enciklopedije)') }}</span>
    <div class="grid gap-1 sm:grid-cols-3">
        @foreach (\App\Models\Artist::ROLES as $k => $l)
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="roles[]" value="{{ $k }}" @checked(in_array($k, $current, true))> {{ __($l) }}</label>
        @endforeach
    </div>
</div>
