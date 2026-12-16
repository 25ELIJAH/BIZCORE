<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-2xl font-semibold">Time logs</h1><p class="text-sm text-slate-500">Hours your team has worked, and how much of it you can bill.</p></div>
        @can('customers.manage')<button type="button" wire:click="create" class="btn-primary">Log time</button>@endcan
    </div>
    <x-ui.stats :items="$stats" />
    <x-ui.pills :current="$filter" :options="['all' => 'All entries', 'billable' => 'Billable', 'non_billable' => 'Non-billable', 'week' => 'This week', 'month' => 'This month']" />
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr>
                <th class="px-4 py-3">Date</th><th class="px-4 py-3">Project</th><th class="px-4 py-3">Service</th><th class="px-4 py-3">Staff</th><th class="px-4 py-3 text-right">Hours</th><th class="px-4 py-3 text-right">Amount ({{ $currency }})</th><th class="px-4 py-3">Billable</th><th class="px-4 py-3"></th>
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($logs as $t)
                    <tr wire:key="time-{{ $t->id }}">
                        <td class="px-4 py-3 text-slate-600">{{ $t->work_date->format('d M Y') }}</td>
                        <td class="px-4 py-3">{{ $t->project?->name ?? '—' }}@if ($t->description)<span class="block text-xs text-slate-500">{{ $t->description }}</span>@endif</td>
                        <td class="px-4 py-3">{{ $t->product?->name ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $t->employee?->fullName() ?? '—' }}</td>
                        <td class="px-4 py-3 text-right">{{ number_format((float) $t->hours, 2) }}</td>
                        <td class="px-4 py-3 text-right">{{ number_format((float) $t->hours * (float) $t->rate, 2) }}</td>
                        <td class="px-4 py-3">{{ $t->billable ? 'Yes' : 'No' }}</td>
                        <td class="px-4 py-3 text-right">@can('customers.manage')<span class="inline-flex gap-3"><button type="button" wire:click="edit({{ $t->id }})" class="text-indigo-600 hover:underline">Edit</button><button type="button" wire:click="delete({{ $t->id }})" wire:confirm="Delete this time entry?" class="text-red-600 hover:underline">Delete</button></span>@endcan</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-12 text-center text-slate-500">No time entries here yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>

    @if ($showForm)
        <x-ui.modal :title="$editingId ? 'Edit time entry' : 'Log time'">
            <form wire:submit="save" class="space-y-4">
                <x-ui.field label="Project" name="form.project_id"><select id="form.project_id" wire:model="form.project_id" class="input"><option value="">No project</option>@foreach ($projects as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></x-ui.field>
                <x-ui.field label="Staff member" name="form.employee_id"><select id="form.employee_id" wire:model="form.employee_id" class="input"><option value="">Not specified</option>@foreach ($employees as $e)<option value="{{ $e->id }}">{{ $e->fullName() }}</option>@endforeach</select></x-ui.field>
                <x-ui.field label="Service" name="form.product_id" hint="Services are products with the type Service."><select id="form.product_id" wire:model="form.product_id" class="input"><option value="">Not specified</option>@foreach ($services as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></x-ui.field>
                <div class="grid gap-4 sm:grid-cols-3">
                    <x-ui.field label="Date" name="form.work_date"><input id="form.work_date" type="date" wire:model="form.work_date" class="input"></x-ui.field>
                    <x-ui.field label="Hours" name="form.hours"><input id="form.hours" type="number" step="0.25" min="0" wire:model="form.hours" class="input"></x-ui.field>
                    <x-ui.field label="Rate per hour" name="form.rate"><input id="form.rate" type="number" step="0.01" min="0" wire:model="form.rate" class="input"></x-ui.field>
                </div>
                <x-ui.field label="What was done" name="form.description"><input id="form.description" type="text" wire:model="form.description" class="input"></x-ui.field>
                <x-ui.toggle label="Billable to the customer" wire:model="form.billable" />
                <div class="flex justify-end gap-2"><button type="button" wire:click="closeModal" class="btn-secondary">Cancel</button><button type="submit" class="btn-primary">Save</button></div>
            </form>
        </x-ui.modal>
    @endif
</div>
