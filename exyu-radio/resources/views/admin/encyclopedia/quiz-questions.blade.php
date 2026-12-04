<div class="sm:col-span-2 border-t border-line pt-4">
    <div class="mb-2 flex items-center gap-2"><h2 class="stat-label flex-1">{{ __('Pitanja') }}</h2>
        @if ($item)<a href="{{ route('admin.quiz-questions.create', ['quiz' => $item->id]) }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('+ Novo pitanje') }}</a>@endif</div>
    @if (! $item)
        <p class="text-sm text-muted">{{ __('Sačuvajte kviz da biste dodali pitanja.') }}</p>
    @elseif ($item->questions->isEmpty())
        <p class="text-sm text-muted">{{ __('Kviz još nema pitanja i ne prikazuje se na sajtu.') }}</p>
    @else
        <ol class="divide-y divide-line text-sm">
            @foreach ($item->questions as $i => $q)
                <li class="flex items-start gap-3 py-2"><span class="w-6 text-muted">{{ $i + 1 }}.</span>
                    <span class="flex-1">{{ $q->t('question') }}<br><span class="text-xs text-muted">{{ __('Tačno:') }} {{ $q->answers()[$q->correct - 1] ?? __('⚠ nepostojeći odgovor') }}</span></span>
                    <a href="{{ route('admin.quiz-questions.edit', $q) }}" class="text-accent">{{ __('uredi') }}</a>
                    <button form="del-q-{{ $q->id }}" class="text-red-400">{{ __('obriši') }}</button>
                    @push('outside')<form id="del-q-{{ $q->id }}" method="POST" action="{{ route('admin.quiz-questions.destroy', $q) }}" data-confirm="{{ __('Obrisati pitanje?') }}">@csrf @method('DELETE')</form>@endpush
                </li>
            @endforeach
        </ol>
    @endif
</div>
