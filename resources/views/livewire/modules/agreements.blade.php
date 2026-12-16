<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-2xl font-semibold">Agreements</h1><p class="text-sm text-slate-500">Client agreements and contracts, from draft to signed.</p></div>
        @can('customers.manage')<button type="button" wire:click="create" class="btn-primary">New agreement</button>@endcan
    </div>
    <x-ui.stats :items="$stats" />
    <x-ui.pills :current="$filter" :options="['all' => 'All'] + $statuses" />
    <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search title, project or customer" aria-label="Search agreements" class="input mb-4 max-w-md">
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr>
                <th class="px-4 py-3">Title</th><th class="px-4 py-3">Customer</th><th class="px-4 py-3">Project</th><th class="px-4 py-3">Created</th><th class="px-4 py-3 text-right">Value ({{ $currency }})</th><th class="px-4 py-3">Status</th><th class="px-4 py-3"></th>
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($agreements as $a)
                    <tr wire:key="agreement-{{ $a->id }}">
                        <td class="px-4 py-3 font-medium">{{ $a->title }}</td>
                        <td class="px-4 py-3">{{ $a->customer?->name ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $a->project?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $a->created_at->format('d M Y') }}</td>
                        <td class="px-4 py-3 text-right">{{ number_format((float) $a->value, 2) }}</td>
                        <td class="px-4 py-3"><span class="badge bg-slate-100 text-slate-700">{{ $statuses[$a->status] }}</span></td>
                        <td class="px-4 py-3 text-right">@can('customers.manage')<button type="button" wire:click="edit({{ $a->id }})" class="text-indigo-600 hover:underline">Open</button>@endcan</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-12 text-center text-slate-500">No agreements here yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $agreements->links() }}</div>

    @if ($showForm)
        <x-ui.modal :title="$editingId ? 'Agreement' : 'New agreement'" maxWidth="max-w-2xl">
            <form wire:submit="save" class="space-y-4">
                <x-ui.field label="Title" name="form.title"><input id="form.title" type="text" wire:model="form.title" class="input"></x-ui.field>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.field label="Customer" name="form.customer_id"><select id="form.customer_id" wire:model="form.customer_id" class="input"><option value="">No customer</option>@foreach ($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></x-ui.field>
                    <x-ui.field label="Project" name="form.project_id"><select id="form.project_id" wire:model="form.project_id" class="input"><option value="">No project</option>@foreach ($projects as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></x-ui.field>
                    <x-ui.field label="Value ({{ $currency }})" name="form.value"><input id="form.value" type="number" step="0.01" min="0" wire:model="form.value" class="input"></x-ui.field>
                    <x-ui.field label="Status" name="form.status"><select id="form.status" wire:model="form.status" class="input">@foreach ($statuses as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></x-ui.field>
                </div>
                <x-ui.field label="Terms" name="form.body"><textarea id="form.body" wire:model="form.body" rows="8" class="input" placeholder="Scope of work, payment terms, dates..."></textarea></x-ui.field>
                <div class="flex justify-end gap-2"><button type="button" wire:click="closeModal" class="btn-secondary">Cancel</button><button type="submit" class="btn-primary">Save agreement</button></div>
            </form>
        </x-ui.modal>
    @endif
</div>
