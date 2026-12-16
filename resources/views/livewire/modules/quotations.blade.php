<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-2xl font-semibold">Quotations</h1><p class="text-sm text-slate-500">Quotes and estimates. An accepted quote becomes an invoice in one click.</p></div>
        @can('sales.create')<button type="button" wire:click="create" class="btn-primary">New quotation</button>@endcan
    </div>
    @error('page')<p class="mb-4 rounded-lg bg-red-50 px-4 py-2 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
    <x-ui.stats :items="$stats" />
    <x-ui.pills :current="$filter" :options="['all' => 'All', 'draft' => 'Draft', 'sent' => 'Sent', 'accepted' => 'Accepted', 'declined' => 'Declined', 'expired' => 'Expired']" />
    <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search quotation number or customer" aria-label="Search quotations" class="input mb-4 max-w-md">
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr>
                <th class="px-4 py-3">Quotation</th><th class="px-4 py-3">Customer</th><th class="px-4 py-3">Date</th><th class="px-4 py-3">Expires</th><th class="px-4 py-3 text-right">Amount ({{ $currency }})</th><th class="px-4 py-3">Status</th><th class="px-4 py-3"></th>
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($quotes as $q)
                    <tr wire:key="quote-{{ $q->id }}">
                        <td class="px-4 py-3 font-medium">{{ $q->number }}</td>
                        <td class="px-4 py-3">{{ $q->customer?->name ?? 'No customer' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $q->quote_date->format('d M Y') }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $q->expiry_date->format('d M Y') }}</td>
                        <td class="px-4 py-3 text-right">{{ number_format((float) $q->total, 2) }}</td>
                        <td class="px-4 py-3"><span class="badge bg-slate-100 text-slate-700">{{ ucfirst($q->displayStatus()) }}</span></td>
                        <td class="px-4 py-3 text-right">
                            @if ($q->sale)
                                <a href="{{ route('sales.show', $q->sale) }}" class="text-indigo-600 hover:underline">{{ $q->sale->invoice?->invoice_number }}</a>
                            @else
                                @can('sales.create')
                                    <span class="inline-flex flex-wrap justify-end gap-3">
                                        @if ($q->status !== 'accepted')<button type="button" wire:click="edit({{ $q->id }})" class="text-indigo-600 hover:underline">Edit</button>@endif
                                        @if ($q->status === 'draft')<button type="button" wire:click="setStatus({{ $q->id }}, 'sent')" class="text-indigo-600 hover:underline">Mark sent</button>@endif
                                        @if (in_array($q->status, ['draft', 'sent'], true))
                                            <button type="button" wire:click="setStatus({{ $q->id }}, 'accepted')" class="text-emerald-700 hover:underline">Accepted</button>
                                            <button type="button" wire:click="setStatus({{ $q->id }}, 'declined')" class="text-red-600 hover:underline">Declined</button>
                                        @endif
                                        @if ($q->status !== 'declined')<button type="button" wire:click="convert({{ $q->id }})" wire:confirm="Create an invoice from {{ $q->number }}? Stock is deducted for any goods on it." class="font-semibold text-indigo-600 hover:underline">Make invoice</button>@endif
                                    </span>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-12 text-center text-slate-500">No quotations here yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $quotes->links() }}</div>

    @if ($showForm)
        <x-ui.modal :title="$editingId ? 'Edit quotation' : 'New quotation'" maxWidth="max-w-2xl">
            <form wire:submit="save" class="space-y-4">
                @error('form')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                <x-ui.field label="Customer" name="customerId"><select id="customerId" wire:model="customerId" class="input"><option value="">No customer</option>@foreach ($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></x-ui.field>
                <div class="grid gap-4 sm:grid-cols-3">
                    <x-ui.field label="Quote date" name="quoteDate"><input id="quoteDate" type="date" wire:model="quoteDate" class="input"></x-ui.field>
                    <x-ui.field label="Valid until" name="expiryDate"><input id="expiryDate" type="date" wire:model="expiryDate" class="input"></x-ui.field>
                    <x-ui.field label="VAT rate (%)" name="taxRate"><input id="taxRate" type="number" step="0.01" min="0" max="100" wire:model="taxRate" class="input"></x-ui.field>
                </div>
                @include('livewire.modules.partials.lines')
                <x-ui.field label="Notes" name="notes"><textarea id="notes" wire:model="notes" rows="2" class="input"></textarea></x-ui.field>
                <div class="flex justify-end gap-2"><button type="button" wire:click="closeModal" class="btn-secondary">Cancel</button><button type="submit" class="btn-primary">Save quotation</button></div>
            </form>
        </x-ui.modal>
    @endif
</div>
