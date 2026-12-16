<div>
    <p class="mb-2 text-sm font-medium text-slate-700">Items</p>
    @foreach ($lines as $i => $line)
        <div wire:key="line-{{ $i }}" class="mb-2 grid grid-cols-12 gap-2">
            <select wire:model.live="lines.{{ $i }}.product_id" aria-label="Product or service" class="input col-span-12 sm:col-span-6">
                <option value="">Choose a product or service</option>
                @foreach ($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
            </select>
            <input type="number" step="0.001" min="0" wire:model="lines.{{ $i }}.quantity" aria-label="Quantity" placeholder="Qty" class="input col-span-4 sm:col-span-2">
            <input type="number" step="0.01" min="0" wire:model="lines.{{ $i }}.unit_price" aria-label="Unit price" placeholder="Price" class="input col-span-6 sm:col-span-3">
            <button type="button" wire:click="removeLine({{ $i }})" class="col-span-2 rounded-lg text-red-600 hover:bg-red-50 sm:col-span-1" aria-label="Remove item">&times;</button>
        </div>
        @foreach (['product_id', 'quantity', 'unit_price'] as $f)
            @error("lines.$i.$f")<p class="mb-2 text-sm text-red-600">{{ $message }}</p>@enderror
        @endforeach
    @endforeach
    @error('lines')<p class="mb-2 text-sm text-red-600">Add at least one item.</p>@enderror
    <button type="button" wire:click="addLine" class="text-sm font-medium text-indigo-600 hover:underline">+ Add item</button>
    @if ($products->isEmpty())<p class="mt-2 text-xs text-slate-500">You have no products or services yet. Add them under Products first.</p>@endif
</div>
