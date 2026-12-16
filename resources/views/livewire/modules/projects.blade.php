<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-2xl font-semibold">Projects</h1><p class="text-sm text-slate-500">Work you are doing for customers, with budgets and deadlines.</p></div>
        @can('customers.manage')<button type="button" wire:click="create" class="btn-primary">New project</button>@endcan
    </div>
    <x-ui.stats :items="$stats" />
    <x-ui.pills :current="$filter" :options="['all' => 'All'] + $statuses + ['overdue' => 'Overdue']" />
    <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search name, code or customer" aria-label="Search projects" class="input mb-4 max-w-md">
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr>
                <th class="px-4 py-3">Project</th><th class="px-4 py-3">Customer</th><th class="px-4 py-3">Lead</th><th class="px-4 py-3">Priority</th><th class="px-4 py-3 text-right">Budget ({{ $currency }})</th><th class="px-4 py-3">End date</th><th class="px-4 py-3">Status</th><th class="px-4 py-3"></th>
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($projects as $p)
                    <tr wire:key="project-{{ $p->id }}">
                        <td class="px-4 py-3"><span class="font-medium">{{ $p->name }}</span><span class="block text-xs text-slate-500">{{ $p->code }}</span></td>
                        <td class="px-4 py-3">{{ $p->customer?->name ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $p->employee?->fullName() ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $priorities[$p->priority] }}</td>
                        <td class="px-4 py-3 text-right">{{ number_format((float) $p->budget, 2) }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $p->end_date?->format('d M Y') ?? '—' }}</td>
                        <td class="px-4 py-3"><span class="badge bg-slate-100 text-slate-700">{{ $statuses[$p->status] }}</span></td>
                        <td class="px-4 py-3 text-right">@can('customers.manage')<button type="button" wire:click="edit({{ $p->id }})" class="text-indigo-600 hover:underline">Edit</button>@endcan</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-12 text-center text-slate-500">No projects here yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $projects->links() }}</div>

    @if ($showForm)
        <x-ui.modal :title="$editingId ? 'Edit project' : 'New project'" maxWidth="max-w-2xl">
            <form wire:submit="save" class="space-y-4">
                <x-ui.field label="Project name" name="form.name"><input id="form.name" type="text" wire:model="form.name" class="input"></x-ui.field>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.field label="Customer" name="form.customer_id"><select id="form.customer_id" wire:model="form.customer_id" class="input"><option value="">No customer</option>@foreach ($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></x-ui.field>
                    <x-ui.field label="Project lead" name="form.employee_id"><select id="form.employee_id" wire:model="form.employee_id" class="input"><option value="">Nobody yet</option>@foreach ($employees as $e)<option value="{{ $e->id }}">{{ $e->fullName() }}</option>@endforeach</select></x-ui.field>
                    <x-ui.field label="Status" name="form.status"><select id="form.status" wire:model="form.status" class="input">@foreach ($statuses as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></x-ui.field>
                    <x-ui.field label="Priority" name="form.priority"><select id="form.priority" wire:model="form.priority" class="input">@foreach ($priorities as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></x-ui.field>
                    <x-ui.field label="Start date" name="form.start_date"><input id="form.start_date" type="date" wire:model="form.start_date" class="input"></x-ui.field>
                    <x-ui.field label="End date" name="form.end_date"><input id="form.end_date" type="date" wire:model="form.end_date" class="input"></x-ui.field>
                </div>
                <x-ui.field label="Budget ({{ $currency }})" name="form.budget"><input id="form.budget" type="number" step="0.01" min="0" wire:model="form.budget" class="input"></x-ui.field>
                <x-ui.field label="Description" name="form.description"><textarea id="form.description" wire:model="form.description" rows="3" class="input"></textarea></x-ui.field>
                <div class="flex justify-end gap-2"><button type="button" wire:click="closeModal" class="btn-secondary">Cancel</button><button type="submit" class="btn-primary">Save project</button></div>
            </form>
        </x-ui.modal>
    @endif
</div>
