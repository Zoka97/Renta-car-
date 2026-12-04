<div class="flex items-center gap-2">
    <a href="{{ route('admin.tracks.duplicates') }}" class="a-btn a-btn-ghost">{{ __('Duplikati') }} @if ($duplicates ?? 0)<span class="badge badge-orange ml-1">{{ $duplicates }}</span>@endif</a>
    <form method="POST" action="{{ route('admin.tracks.import') }}" enctype="multipart/form-data" class="flex items-center gap-2" x-data>
        @csrf
        <label class="a-btn a-btn-ghost cursor-pointer" title="{{ __('CSV kolone: izvođač; pesma; album; godina; trajanje (mm:ss); žanr; prava (cleared|restricted|unknown); ID u streaming sistemu') }}">{{ __('Uvoz CSV') }}<input type="file" name="csv" accept=".csv,text/csv,text/plain" class="hidden" @change="$el.form.submit()"></label>
    </form>
</div>
