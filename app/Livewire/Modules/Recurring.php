<?php

namespace App\Livewire\Modules;

use App\Exceptions\BusinessRuleException;
use App\Exceptions\InsufficientStockException;
use App\Livewire\Concerns\HasLineItems;
use App\Models\Customer;
use App\Models\Product;
use App\Models\RecurringInvoice;
use App\Services\RecurringInvoiceService;
use App\Support\Money;
use App\Support\Tenancy\CurrentCompany;
use Carbon\Carbon;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Recurring invoices')]
class Recurring extends Component
{
    use HasLineItems;

    public string $filter = 'all';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public $customerId = '';

    public string $frequency = 'monthly';

    public string $nextDate = '';

    public string $taxRate = '0';

    public function mount(): void
    {
        $this->authorize('sales.view');
    }

    public function create(): void
    {
        $this->authorize('sales.create');
        $this->reset('editingId', 'name', 'customerId', 'frequency', 'lines');
        $this->resetValidation();
        $this->nextDate = today()->toDateString();
        $this->taxRate = (string) app(CurrentCompany::class)->get()->setting('tax_rate', 0);
        $this->addLine();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->authorize('sales.create');
        $r = RecurringInvoice::findOrFail($id);
        $this->resetValidation();
        $this->editingId = $r->id;
        $this->name = $r->name;
        $this->customerId = $r->customer_id;
        $this->frequency = $r->frequency;
        $this->nextDate = $r->next_date->toDateString();
        $this->taxRate = (string) $r->tax_rate;
        $this->lines = $r->items;
        $this->showForm = true;
    }

    public function closeModal(): void
    {
        $this->showForm = false;
    }

    public function save(): void
    {
        $this->authorize('sales.create');
        $this->validate($this->lineRules() + [
            'name' => ['required', 'string', 'max:255'],
            'customerId' => ['required', Rule::exists('customers', 'id')->where('company_id', app(CurrentCompany::class)->id())],
            'frequency' => ['required', Rule::in(array_keys(RecurringInvoiceService::FREQUENCIES))],
            'nextDate' => ['required', 'date'],
            'taxRate' => ['required', 'numeric', 'min:0', 'max:100'],
        ], [], ['customerId' => 'customer', 'nextDate' => 'next invoice date']);

        $schedule = $this->editingId ? RecurringInvoice::findOrFail($this->editingId) : new RecurringInvoice;
        $date = Carbon::parse($this->nextDate);
        $schedule->fill([
            'name' => trim($this->name), 'customer_id' => $this->customerId, 'frequency' => $this->frequency,
            'next_date' => $date, 'tax_rate' => $this->taxRate,
            'anchor_day' => $schedule->exists && $schedule->next_date->isSameDay($date) ? $schedule->anchor_day : $date->day,
            'items' => array_map(fn ($l) => ['product_id' => (int) $l['product_id'], 'quantity' => (string) $l['quantity'], 'unit_price' => Money::round((string) $l['unit_price'])], $this->lines),
        ])->save();
        $this->showForm = false;
    }

    public function toggle(int $id): void
    {
        $this->authorize('sales.create');
        $r = RecurringInvoice::findOrFail($id);
        $r->update(['is_active' => ! $r->is_active]);
    }

    public function generate(int $id, RecurringInvoiceService $service)
    {
        $this->authorize('sales.create');
        $this->resetValidation();
        try {
            $sale = $service->generate(RecurringInvoice::findOrFail($id));
        } catch (BusinessRuleException|InsufficientStockException $e) {
            $this->addError('page', $e->getMessage());

            return null;
        }

        return $this->redirectRoute('sales.show', $sale);
    }

    public function render()
    {
        $today = today()->toDateString();

        return view('livewire.modules.recurring', [
            'schedules' => RecurringInvoice::with('customer')
                ->when($this->filter === 'due', fn ($q) => $q->where('is_active', true)->whereDate('next_date', '<=', $today))
                ->when($this->filter === 'paused', fn ($q) => $q->where('is_active', false))
                ->orderByDesc('is_active')->orderBy('next_date')->get(),
            'stats' => [
                'Active' => RecurringInvoice::where('is_active', true)->count(),
                'Due now' => RecurringInvoice::where('is_active', true)->whereDate('next_date', '<=', $today)->count(),
                'Paused' => RecurringInvoice::where('is_active', false)->count(),
            ],
            'frequencies' => RecurringInvoiceService::FREQUENCIES,
            'customers' => Customer::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'products' => Product::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
