<div>
    <select wire:model.live="propertyId"
            class="fi-input block h-9 rounded-md border-gray-300 text-sm dark:bg-gray-900 dark:text-gray-200">
        <option value="">Property…</option>
        @foreach($properties as $p)
            <option value="{{ $p->id }}">{{ $p->name }}</option>
        @endforeach
    </select>
</div>
