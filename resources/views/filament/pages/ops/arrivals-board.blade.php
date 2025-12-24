<x-filament-panels::page>
    <div class="flex items-center justify-between gap-2 mb-3">
        <div class="flex items-center gap-2">
            <x-filament::input.wrapper>
                <input type="date" wire:model.live="date"
                       class="fi-input block h-9 rounded-md border-gray-300 text-sm dark:bg-gray-900 dark:text-gray-200" />
            </x-filament::input.wrapper>

            <x-filament::input.wrapper>
                <x-filament::input wire:model.live.debounce.350ms="search" placeholder="Search guest / remarks…" />
            </x-filament::input.wrapper>
        </div>

        <div class="text-xs text-gray-500">
            Property ID: {{ session('property_id') ?? '—' }}
        </div>
    </div>

    <div class="overflow-x-auto border rounded-lg">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50 border-b">
            <tr>
                <th class="px-3 py-2 text-left">Guest</th>
                <th class="px-3 py-2 text-left w-16">Pax</th>
                <th class="px-3 py-2 text-left w-24">Time</th>
                <th class="px-3 py-2 text-left w-28">Status</th>
                <th class="px-3 py-2 text-left">Remarks</th>
            </tr>
            </thead>
            <tbody>
            @forelse($rows as $r)
                <tr class="border-t hover:bg-gray-50">
                    <td class="px-3 py-2 font-medium">{{ $r['guest_name'] ?? '' }}</td>
                    <td class="px-3 py-2">{{ $r['pax'] ?? '' }}</td>
                    <td class="px-3 py-2">{{ $r['time'] ?? '' }}</td>
                    <td class="px-3 py-2">{{ $r['status'] ?? '' }}</td>
                    <td class="px-3 py-2 text-gray-600">{{ $r['remarks'] ?? '' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-3 py-6 text-center text-gray-500">No arrivals found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
