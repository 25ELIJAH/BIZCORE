<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-2xl font-semibold">Recurring invoices</h1><p class="text-sm text-slate-500">For customers you bill on a schedule. When one is due, create the invoice with one click.</p></div>
        @can('sales.create')<button type="button" wire:click="create" class="btn-primary">New schedule</button>@endcan
    </div>
    @error('page')<p class="mb-4 rounded-lg bg-red-50 px-4 py-2 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
    <x-ui.stats :items="$stats" />
    <x-ui.pills :current="$filter" :options="['all' => 'All', 'due' => 'Due now', 'paused' => 'Paused']" />
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr>
                <th class="px-4 py-3">Name</th><th class="px-4 py-3">Customer</th><th class="px-4 py-3">Repeats</th><th class="px-4 py-3">Next invoice</th><th class="px-4 py-3">Status</th><th class="px-4 py-3"></th>
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($schedules as $r)
                    @php $due = $r->is_active && $r->next_date->lte(today()); @endphp
                    <tr wire:key="rec-{{ $r->id }}">
                        <td class="px-4 py-3 font-medium">{{ $r->name }}</td>
                        <td class="px-4 py-3">{{ $r->customer?->name }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $frequencies[$r->frequency] }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $r->next_date->format('d M Y') }}</td>
                        <td class="px-4 py-3"><span class="badge {{ ! $r->is_active ? 'bg-slate-100 text-slate-600' : ($due ? 'bg-amber-100 text-amber-800' : 'bg-emerald-50 text-emerald-700') }}">{{ ! $r->is_active ? 'Paused' : ($due ? 'Due now' : 'Active') }}</span></td>
                        <td class="px-4 py-3 text-right">
                            @can('sales.create')
                                <span class="inline-flex flex-wrap justify-end gap-3">
                                    @if ($due)<button type="button" wire:click="generate({{ $r->id }})" wire:confirm="Create the invoice for this schedule now?" class="font-semibold text-indigo-600 hover:underline">Create invoice</button>@endif
                                    <button type="button" wire:click="edit({{ $r->id }})" class="text-indigo-600 hover:underline">Edit</button>
                                    <button type="button" wire:click="toggle({{ $r->id }})" class="text-slate-600 hover:underline">{{ $r->is_active ? 'Pause' : 'Resume' }}</button>
                                </span>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-12 text-center text-slate-500">No recurring invoices here yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($showForm)
        <x-ui.modal :title="$editingId ? 'Edit schedule' : 'New recurring invoice'" maxWidth="max-w-2xl">
            <form wire:submit="save" class="space-y-4">
                <x-ui.field label="Name" name="name" hint="For example: Monthly website hosting"><input id="name" type="text" wire:model="name" class="input"></x-ui.field>
                <x-ui.field label="Customer" name="customerId"><select id="customerId" wire:model="customerId" class="input"><option value="">Choose a customer</option>@foreach ($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></x-ui.field>
                <div class="grid gap-4 sm:grid-cols-3">
                    <x-ui.field label="Repeats" name="frequency"><select id="frequency" wire:model="frequency" class="input">@foreach ($frequencies as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select></x-ui.field>
                    <x-ui.field label="Next invoice date" name="nextDate"><input id="nextDate" type="date" wire:model="nextDate" class="input"></x-ui.field>
                    <x-ui.field label="VAT rate (%)" name="taxRate"><input id="taxRate" type="number" step="0.01" min="0" max="100" wire:model="taxRate" class="input"></x-ui.field>
                </div>
                @include('livewire.modules.partials.lines')
                <div class="flex justify-end gap-2"><button type="button" wire:click="closeModal" class="btn-secondary">Cancel</button><button type="submit" class="btn-primary">Save schedule</button></div>
            </form>
        </x-ui.modal>
    @endif
</div>
