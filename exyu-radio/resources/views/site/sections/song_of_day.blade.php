@if (module_enabled('retro_features') && ($song = \App\Models\SongOfDay::today()))
<section class="container-x py-14">
    <x-section-header :kicker="$section->t('subtitle') ?: __('Svaki dan jedna')" :title="$section->t('title') ?: __('Pesma dana')" :link="lroute('song_of_day')" :linkText="__('Arhiva')" />
    @include('site.retro.song-card', ['song' => $song, 'big' => true])
</section>
@endif
