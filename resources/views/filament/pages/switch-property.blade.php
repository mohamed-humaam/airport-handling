<x-filament-panels::page>
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="text-center">
            <h1 class="text-2xl font-bold">Select Property</h1>
            <p class="text-gray-500 text-sm mt-1">Pick the property you want to manage right now.</p>
        </div>

        <div class="flex justify-center">
            <x-filament::button
                tag="a"
                href="{{ route('filament.app.resources.properties.create') }}"
                icon="heroicon-m-plus"
            >
                Create Property
            </x-filament::button>
        </div>

        @if(empty($properties))
            <div class="p-6 rounded-xl border bg-white text-center space-y-2">
                <div class="text-lg font-semibold">No properties linked</div>
                <div class="text-sm text-gray-500">
                    This tenant has no properties assigned in <code>property_tenants</code>.
                </div>
            </div>
        @else
            <div class="grid sm:grid-cols-2 gap-3">
                @foreach($properties as $p)
                    <button
                        wire:click="selectProperty({{ $p['id'] }})"
                        class="text-left p-4 rounded-xl border bg-white hover:bg-gray-50 transition"
                    >
                        <div class="font-semibold">{{ $p['name'] }}</div>
                        <div class="text-xs text-gray-500">{{ $p['code'] ?? '—' }}</div>
                    </button>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-panels::page>
