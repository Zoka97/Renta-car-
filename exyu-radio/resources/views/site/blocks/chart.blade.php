@if (module_enabled('chart'))<div class="{{ $wide ? 'container-x' : '' }} my-8"><livewire:chart-vote :compact="true" :limit="(int) ($data['count'] ?? 10)" /></div>@endif
