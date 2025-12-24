<x-filament-panels::page>
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="text-center">
            <h1 class="text-2xl font-bold">Select Organization</h1>
            <p class="text-gray-500 text-sm mt-1">Choose which organization you want to operate under.</p>
        </div>

        <div class="flex justify-center">
            <x-filament::button
                tag="a"
                href="{{ route('filament.app.resources.tenants.create') }}"
                icon="heroicon-m-plus"
            >
                Create Organization
            </x-filament::button>
        </div>

        @if(empty($tenants))
            <div class="p-6 rounded-xl border bg-white text-center space-y-2">
                <div class="text-lg font-semibold">No organizations found</div>
                <div class="text-sm text-gray-500">
                    Your user is not assigned to any tenant yet.
                    Attach your user to a tenant in the <code>tenant_users</code> table.
                </div>
            </div>
        @else
            <div class="grid sm:grid-cols-2 gap-3">
                @foreach($tenants as $t)
                    <button
                        wire:click="selectTenant({{ $t['id'] }})"
                        class="text-left p-4 rounded-xl border bg-white hover:bg-gray-50 transition"
                    >
                        <div class="font-semibold">{{ $t['name'] }}</div>
                        <div class="text-xs text-gray-500">{{ $t['slug'] }}</div>
                    </button>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-panels::page>
