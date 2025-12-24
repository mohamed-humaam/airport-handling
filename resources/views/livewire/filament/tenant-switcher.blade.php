<div>
    <select wire:model.live="tenantId"
            class="fi-input block h-9 rounded-md border-gray-300 text-sm dark:bg-gray-900 dark:text-gray-200">
        <option value="">Org…</option>
        @foreach($tenants as $t)
            <option value="{{ $t->id }}">{{ $t->name }}</option>
        @endforeach
    </select>
</div>
