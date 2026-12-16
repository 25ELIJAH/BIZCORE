<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-2xl font-semibold">Payroll</h1><p class="text-sm text-slate-500">Salary runs for your active employees. Marking a run paid records it as an expense in Finance.</p></div>
        <button type="button" wire:click="create" class="btn-primary">New salary run</button>
    </div>
    <x-ui.stats :items="$stats" />
    <x-ui.pills :current="$filter" :options="['all' => 'All', 'draft' => 'Draft', 'approved' => 'Approved', 'paid' => 'Paid', 'void' => 'Void']" />
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr>
                <th class="px-4 py-3">Run</th><th class="px-4 py-3">Period</th><th class="px-4 py-3">Frequency</th><th class="px-4 py-3 text-right">Employees</th><th class="px-4 py-3 text-right">Net pay ({{ $currency }})</th><th class="px-4 py-3">Status</th><th class="px-4 py-3"></th>
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($runs as $r)
                    <tr wire:key="run-{{ $r->id }}">
                        <td class="px-4 py-3 font-medium">{{ $r->number }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $r->period_start->format('d M') }} to {{ $r->period_end->format('d M Y') }}</td>
                        <td class="px-4 py-3">{{ ['weekly' => 'Weekly', 'biweekly' => 'Every 2 weeks', 'monthly' => 'Monthly'][$r->frequency] }}</td>
                        <td class="px-4 py-3 text-right">{{ $r->items_count }}</td>
                        <td class="px-4 py-3 text-right">{{ number_format((float) $r->net_total, 2) }}</td>
                        <td class="px-4 py-3"><span class="badge bg-slate-100 text-slate-700">{{ ucfirst($r->status) }}</span></td>
                        <td class="px-4 py-3 text-right"><button type="button" wire:click="open({{ $r->id }})" class="text-indigo-600 hover:underline">Open</button></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-12 text-center text-slate-500">No salary runs here yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $runs->links() }}</div>

    @if ($showForm)
        <x-ui.modal title="New salary run">
            <form wire:submit="save" class="space-y-4">
                @error('form')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.field label="Period from" name="periodStart"><input id="periodStart" type="date" wire:model="periodStart" class="input"></x-ui.field>
                    <x-ui.field label="Period to" name="periodEnd"><input id="periodEnd" type="date" wire:model="periodEnd" class="input"></x-ui.field>
                </div>
                <x-ui.field label="Frequency" name="frequency"><select id="frequency" wire:model="frequency" class="input"><option value="monthly">Monthly</option><option value="biweekly">Every 2 weeks</option><option value="weekly">Weekly</option></select></x-ui.field>
                <p class="text-xs text-slate-500">Every active employee is added with the salary on their profile. You can change the amounts before approving.</p>
                <div class="flex justify-end gap-2"><button type="button" wire:click="closeModal" class="btn-secondary">Cancel</button><button type="submit" class="btn-primary">Create run</button></div>
            </form>
        </x-ui.modal>
    @endif

    @if ($run)
        @php $draft = $run->status === 'draft'; @endphp
        <x-ui.modal :title="$run->number.' · '.ucfirst($run->status)" maxWidth="max-w-3xl">
            @error('run')<p class="mb-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr>
                        <th class="py-2 pr-3">Employee</th><th class="py-2 pr-3">Basic</th><th class="py-2 pr-3">Allowances</th><th class="py-2 pr-3">Deductions</th><th class="py-2 text-right">Net</th>
                    </tr></thead>
                    <tbody>
                        @foreach ($run->items as $item)
                            <tr wire:key="item-{{ $item->id }}">
                                <td class="py-1.5 pr-3 font-medium">{{ $item->employee_name }}</td>
                                @foreach (['basic', 'allowances', 'deductions'] as $f)
                                    <td class="py-1.5 pr-3">@if ($draft)<input type="number" step="0.01" min="0" wire:model="rows.{{ $item->id }}.{{ $f }}" aria-label="{{ ucfirst($f) }} for {{ $item->employee_name }}" class="input !w-28">@else{{ number_format((float) $item->{$f}, 2) }}@endif</td>
                                @endforeach
                                <td class="py-1.5 text-right">{{ number_format((float) $item->net, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-3 text-right text-sm font-semibold">Total net: {{ $currency }} {{ number_format((float) $run->items->sum('net'), 2) }}</p>
            <p class="mt-2 text-xs text-slate-500">PAYE, NSSF, SHIF and Housing Levy are not calculated automatically. Enter them under Deductions.</p>
            <div class="mt-4 flex flex-wrap justify-end gap-2">
                @if (in_array($run->status, ['draft', 'approved'], true))<button type="button" wire:click="act('void')" wire:confirm="Void this salary run?" class="btn-secondary !text-red-600">Void</button>@endif
                @if ($draft)
                    <button type="button" wire:click="act('save')" class="btn-secondary">Save amounts</button>
                    <button type="button" wire:click="act('approve')" class="btn-primary">Approve</button>
                @elseif ($run->status === 'approved')
                    <button type="button" wire:click="act('pay')" wire:confirm="Mark this run as paid and record it as an expense? This cannot be undone." class="btn-primary">Mark as paid</button>
                @endif
            </div>
        </x-ui.modal>
    @endif
</div>
