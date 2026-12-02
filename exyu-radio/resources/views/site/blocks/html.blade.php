{{-- Raw HTML block: only users with settings.manage permission can create/edit it (enforced in PageController). --}}
<div class="{{ $wide ? 'container-x' : '' }} my-6">{!! $data['html'] ?? '' !!}</div>
