<?php

namespace App\Livewire\Modules;

use App\Exceptions\BusinessRuleException;
use App\Exceptions\InsufficientStockException;
use App\Livewire\Concerns\HasLineItems;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Quotation;
use App\Services\QuotationService;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Quotations')]
class Quotations extends Component
{
    use HasLineItems, WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $filter = 'all';

    public bool $showForm = false;

    public ?int $editingId = null;

    public $customerId = '';

    public string $quoteDate = '';

    public string $expiryDate = '';

    public string $taxRate = '0';

    public string $notes = '';

    public function mount(): void
    {
        $this->authorize('sales.view');
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['search', 'filter'], true)) {
            $this->resetPage();
        }
    }

    public function create(): void
    {
        $this->authorize('sales.create');
        $this->reset('editingId', 'customerId', 'notes', 'lines');
        $this->resetValidation();
        $this->quoteDate = today()->toDateString();
        $this->expiryDate = today()->addDays(30)->toDateString();
        $this->taxRate = (string) app(CurrentCompany::class)->get()->setting('tax_rate', 0);
        $this->addLine();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->authorize('sales.create');
        $q = Quotation::findOrFail($id);
        $this->resetValidation();
        $this->editingId = $q->id;
        $this->customerId = $q->customer_id ?? '';
        $this->quoteDate = $q->quote_date->toDateString();
        $this->expiryDate = $q->expiry_date->toDateString();
        $this->taxRate = (string) $q->tax_rate;
        $this->notes = (string) $q->notes;
        $this->lines = array_map(fn ($i) => ['product_id' => $i['product_id'], 'quantity' => $i['quantity'], 'unit_price' => $i['unit_price']], $q->items);
        $this->showForm = true;
    }

    public function closeModal(): void
    {
        $this->showForm = false;
    }

    public function save(QuotationService $service): void
    {
        $this->authorize('sales.create');
        $this->validate($this->lineRules() + [
            'customerId' => ['nullable', Rule::exists('customers', 'id')->where('company_id', app(CurrentCompany::class)->id())],
            'quoteDate' => ['required', 'date'],
            'expiryDate' => ['required', 'date', 'after_or_equal:quoteDate'],
            'taxRate' => ['required', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $service->save([
                'customer_id' => $this->customerId ?: null, 'quote_date' => $this->quoteDate, 'expiry_date' => $this->expiryDate,
                'tax_rate' => $this->taxRate, 'notes' => $this->notes ?: null, 'items' => $this->lines,
            ], $this->editingId ? Quotation::findOrFail($this->editingId) : null);
        } catch (BusinessRuleException $e) {
            $this->addError('form', $e->getMessage());

            return;
        }
        $this->showForm = false;
    }

    public function setStatus(int $id, string $status, QuotationService $service): void
    {
        $this->authorize('sales.create');
        $this->resetValidation();
        try {
            $service->setStatus(Quotation::findOrFail($id), $status);
        } catch (BusinessRuleException $e) {
            $this->addError('page', $e->getMessage());
        }
    }

    public function convert(int $id, QuotationService $service)
    {
        $this->authorize('sales.create');
        $this->resetValidation();
        try {
            $sale = $service->convert(Quotation::findOrFail($id));
        } catch (BusinessRuleException|InsufficientStockException $e) {
            $this->addError('page', $e->getMessage());

            return null;
        }

        return $this->redirectRoute('sales.show', $sale);
    }

    public function render()
    {
        $today = today()->toDateString();
        $term = '%'.addcslashes($this->search, '%_\\').'%';
        $quotes = Quotation::with(['customer', 'sale.invoice'])
            ->when(in_array($this->filter, ['draft', 'sent'], true), fn ($q) => $q->where('status', $this->filter)->whereDate('expiry_date', '>=', $today))
            ->when(in_array($this->filter, ['accepted', 'declined'], true), fn ($q) => $q->where('status', $this->filter))
            ->when($this->filter === 'expired', fn ($q) => $q->whereIn('status', ['draft', 'sent'])->whereDate('expiry_date', '<', $today))
            ->when($this->search !== '', fn ($q) => $q->where(fn ($w) => $w->where('number', 'like', $term)->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $term))))
            ->latest('id')->paginate(15);

        $currency = app(CurrentCompany::class)->get()->currency;

        return view('livewire.modules.quotations', [
            'quotes' => $quotes,
            'currency' => $currency,
            'stats' => [
                'Total value' => $currency.' '.number_format((float) Quotation::sum('total'), 2),
                'Accepted, not yet invoiced' => $currency.' '.number_format((float) Quotation::where('status', 'accepted')->whereNull('sale_id')->sum('total'), 2),
                'Sent' => Quotation::where('status', 'sent')->whereDate('expiry_date', '>=', $today)->count(),
                'Drafts' => Quotation::where('status', 'draft')->whereDate('expiry_date', '>=', $today)->count(),
            ],
            'customers' => Customer::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'products' => Product::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
