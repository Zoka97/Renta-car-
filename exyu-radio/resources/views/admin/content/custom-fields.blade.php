{{-- $fields: CustomField collection, $values: array --}}
@if ($fields->isNotEmpty())
<div class="a-card grid gap-4 p-5 sm:grid-cols-2">
    <h2 class="font-display text-xl text-cream sm:col-span-2">{{ __('Dodatna polja') }}</h2>
    @foreach ($fields as $cf)
        @php
            $map = ['text' => 'text', 'textarea' => 'textarea', 'number' => 'number', 'url' => 'url', 'date' => 'date', 'boolean' => 'checkbox', 'select' => 'select', 'image' => 'media'];
            $def = ['name' => 'cf['.$cf->key.']', 'label' => $cf->t('label'), 'type' => $map[$cf->type] ?? 'text', 'options' => collect((array) $cf->options)->mapWithKeys(fn ($o) => [$o => $o])->all(),
                    'translatable' => $cf->is_translatable && in_array($cf->type, ['text', 'textarea'], true), 'span' => in_array($cf->type, ['textarea', 'image'], true) ? 'sm:col-span-2' : ''];
        @endphp
        <x-admin.field :f="$def" :value="$values[$cf->key] ?? null" />
    @endforeach
</div>
@endif
