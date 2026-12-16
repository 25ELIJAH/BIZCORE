<?php

namespace App\Livewire\Modules;

use App\Models\Agreement;
use App\Models\Customer;
use App\Models\Project;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Agreements')]
class Agreements extends Component
{
    use WithPagination;

    public const STATUSES = ['draft' => 'Draft', 'sent' => 'Sent', 'signed' => 'Signed', 'void' => 'Void'];

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $filter = 'all';

    public bool $showForm = false;

    public ?int $editingId = null;

    public array $form = [];

    public function mount(): void
    {
        $this->authorize('customers.view');
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['search', 'filter'], true)) {
            $this->resetPage();
        }
    }

    public function create(): void
    {
        $this->authorize('customers.manage');
        $this->resetValidation();
        $this->editingId = null;
        $this->form = ['title' => '', 'customer_id' => '', 'project_id' => '', 'body' => '', 'value' => '0', 'status' => 'draft'];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->authorize('customers.manage');
        $a = Agreement::findOrFail($id);
        $this->resetValidation();
        $this->editingId = $a->id;
        $this->form = ['title' => $a->title, 'customer_id' => $a->customer_id ?? '', 'project_id' => $a->project_id ?? '', 'body' => (string) $a->body, 'value' => (string) $a->value, 'status' => $a->status];
        $this->showForm = true;
    }

    public function closeModal(): void
    {
        $this->showForm = false;
    }

    public function save(): void
    {
        $this->authorize('customers.manage');
        foreach (['customer_id', 'project_id', 'body'] as $k) {
            $this->form[$k] = ($this->form[$k] ?? '') === '' ? null : $this->form[$k];
        }
        $company = app(CurrentCompany::class)->id();
        $data = $this->validate([
            'form.title' => ['required', 'string', 'max:255'],
            'form.customer_id' => ['nullable', Rule::exists('customers', 'id')->where('company_id', $company)],
            'form.project_id' => ['nullable', Rule::exists('projects', 'id')->where('company_id', $company)],
            'form.body' => ['nullable', 'string', 'max:60000'],
            'form.value' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'form.status' => ['required', Rule::in(array_keys(self::STATUSES))],
        ], [], ['form.title' => 'title', 'form.value' => 'value'])['form'];

        $this->editingId ? Agreement::findOrFail($this->editingId)->update($data) : Agreement::create($data);
        $this->showForm = false;
    }

    public function render()
    {
        $term = '%'.addcslashes($this->search, '%_\\').'%';
        $currency = app(CurrentCompany::class)->get()->currency;

        return view('livewire.modules.agreements', [
            'agreements' => Agreement::with(['customer', 'project'])
                ->when(isset(self::STATUSES[$this->filter]), fn ($q) => $q->where('status', $this->filter))
                ->when($this->search !== '', fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', $term)->orWhereHas('project', fn ($p) => $p->where('name', 'like', $term))->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $term))))
                ->latest('id')->paginate(15),
            'stats' => [
                'Sent + signed value' => $currency.' '.number_format((float) Agreement::whereIn('status', ['sent', 'signed'])->sum('value'), 2),
                'Signed' => Agreement::where('status', 'signed')->count(),
                'Sent' => Agreement::where('status', 'sent')->count(),
                'Drafts' => Agreement::where('status', 'draft')->count(),
            ],
            'currency' => $currency,
            'customers' => Customer::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'projects' => Project::orderBy('name')->get(['id', 'name']),
            'statuses' => self::STATUSES,
        ]);
    }
}
