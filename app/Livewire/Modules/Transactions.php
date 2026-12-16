<?php

namespace App\Livewire\Modules;

use App\Models\Payment;
use App\Support\Tenancy\CurrentCompany;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Transactions')]
class Transactions extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $filter = 'all';

    public function mount(): void
    {
        $this->authorize('sales.view');
    }

    public function updating(string $property): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $company = app(CurrentCompany::class)->get();
        $methods = $company->paymentMethods();
        $term = '%'.addcslashes($this->search, '%_\\').'%';
        $payments = Payment::active()->with(['sale.invoice', 'sale.customer'])
            ->when($this->filter !== 'all', fn ($q) => $q->where('method', $this->filter))
            ->when($this->search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('reference', 'like', $term)->orWhere('payer_name', 'like', $term)
                ->orWhereHas('sale.invoice', fn ($i) => $i->where('invoice_number', 'like', $term))
                ->orWhereHas('sale.customer', fn ($c) => $c->where('name', 'like', $term))))
            ->latest('paid_at')->latest('id')->paginate(20);

        $money = fn ($v) => $company->currency.' '.number_format((float) $v, 2);

        return view('livewire.modules.transactions', [
            'payments' => $payments,
            'currency' => $company->currency,
            'methods' => $methods,
            'stats' => [
                'Total collected' => $money(Payment::active()->sum('amount')),
                'This month' => $money(Payment::active()->whereDate('paid_at', '>=', today()->startOfMonth()->toDateString())->sum('amount')),
                'Transactions' => Payment::active()->count(),
            ],
        ]);
    }
}
