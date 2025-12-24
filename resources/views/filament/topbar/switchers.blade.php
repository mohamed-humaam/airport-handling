<div class="flex items-center gap-2">
    @livewire('filament.tenant-switcher')

    @if(tenant())
        @livewire('filament.property-switcher')
    @endif
</div>
