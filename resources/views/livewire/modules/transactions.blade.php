<div>
    <div class="mb-6"><h1 class="text-2xl font-semibold">Transactions</h1><p class="text-sm text-slate-500">Every payment received from customers, in one list.</p></div>
    <x-ui.stats :items="$stats" />
    <x-ui.pills :current="$filter" :options="['all' => 'All methods'] + $methods" />
    <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search invoice, customer, payer or code" aria-label="Search transactions" class="input mb-4 max-w-md">
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr>
                <th class="px-4 py-3">Date</th><th class="px-4 py-3">Invoice</th><th class="px-4 py-3">Customer</th><th class="px-4 py-3">Method</th><th class="px-4 py-3">Reference</th><th class="px-4 py-3 text-right">Amount ({{ $currency }})</th>
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($payments as $p)
                    <tr wire:key="tx-{{ $p->id }}">
                        <td class="px-4 py-3 text-slate-600">{{ $p->paid_at->format('d M Y') }}</td>
                        <td class="px-4 py-3">@if ($p->sale)<a href="{{ route('sales.show', $p->sale) }}" class="font-medium text-indigo-600 hover:underline">{{ $p->sale->invoice?->invoice_number }}</a>@endif</td>
                        <td class="px-4 py-3">{{ $p->sale?->customer?->name ?? $p->payer_name ?? 'Walk-in customer' }}</td>
                        <td class="px-4 py-3">{{ $methods[$p->method] ?? $p->method }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $p->reference ?? '—' }}</td>
                        <td class="px-4 py-3 text-right font-medium">{{ number_format((float) $p->amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-12 text-center text-slate-500">No payments here yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $payments->links() }}</div>
</div>
