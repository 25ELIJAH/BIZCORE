<?php

namespace App\Livewire\Modules;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\Project;
use App\Services\DocumentNumberService;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Projects')]
class Projects extends Component
{
    use WithPagination;

    public const STATUSES = ['not_started' => 'Not started', 'active' => 'Active', 'on_hold' => 'On hold', 'completed' => 'Completed'];

    public const PRIORITIES = ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High'];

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
        $this->form = ['name' => '', 'customer_id' => '', 'employee_id' => '', 'description' => '', 'priority' => 'medium', 'status' => 'not_started', 'budget' => '0', 'start_date' => '', 'end_date' => ''];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->authorize('customers.manage');
        $p = Project::findOrFail($id);
        $this->resetValidation();
        $this->editingId = $p->id;
        $this->form = [
            'name' => $p->name, 'customer_id' => $p->customer_id ?? '', 'employee_id' => $p->employee_id ?? '', 'description' => (string) $p->description,
            'priority' => $p->priority, 'status' => $p->status, 'budget' => (string) $p->budget,
            'start_date' => $p->start_date?->toDateString() ?? '', 'end_date' => $p->end_date?->toDateString() ?? '',
        ];
        $this->showForm = true;
    }

    public function closeModal(): void
    {
        $this->showForm = false;
    }

    public function save(DocumentNumberService $numbers): void
    {
        $this->authorize('customers.manage');
        foreach (['customer_id', 'employee_id', 'start_date', 'end_date', 'description'] as $k) {
            $this->form[$k] = ($this->form[$k] ?? '') === '' ? null : $this->form[$k];
        }
        $company = app(CurrentCompany::class)->id();
        $data = $this->validate([
            'form.name' => ['required', 'string', 'max:255'],
            'form.customer_id' => ['nullable', Rule::exists('customers', 'id')->where('company_id', $company)],
            'form.employee_id' => ['nullable', Rule::exists('employees', 'id')->where('company_id', $company)],
            'form.description' => ['nullable', 'string', 'max:5000'],
            'form.priority' => ['required', Rule::in(array_keys(self::PRIORITIES))],
            'form.status' => ['required', Rule::in(array_keys(self::STATUSES))],
            'form.budget' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'form.start_date' => ['nullable', 'date'],
            'form.end_date' => array_merge(['nullable', 'date'], $this->form['start_date'] ? ['after_or_equal:form.start_date'] : []),
        ], [], ['form.name' => 'name', 'form.budget' => 'budget', 'form.end_date' => 'end date'])['form'];

        DB::transaction(function () use ($data, $numbers) {
            if ($this->editingId) {
                Project::findOrFail($this->editingId)->update($data);
            } else {
                Project::create($data + ['code' => $numbers->next('project', 'PRJ')]);
            }
        });
        $this->showForm = false;
    }

    public function render()
    {
        $today = today()->toDateString();
        $term = '%'.addcslashes($this->search, '%_\\').'%';
        $overdue = fn ($q) => $q->where('status', '!=', 'completed')->whereDate('end_date', '<', $today);

        return view('livewire.modules.projects', [
            'projects' => Project::with(['customer', 'employee'])
                ->when(isset(self::STATUSES[$this->filter]), fn ($q) => $q->where('status', $this->filter))
                ->when($this->filter === 'overdue', $overdue)
                ->when($this->search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('code', 'like', $term)->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $term))))
                ->latest('id')->paginate(15),
            'stats' => [
                'All projects' => Project::count(),
                'Active' => Project::where('status', 'active')->count(),
                'Completed' => Project::where('status', 'completed')->count(),
                'Overdue' => Project::query()->where($overdue)->count(),
            ],
            'currency' => app(CurrentCompany::class)->get()->currency,
            'customers' => Customer::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'employees' => Employee::where('status', Employee::ACTIVE)->orderBy('first_name')->get(['id', 'first_name', 'last_name']),
            'statuses' => self::STATUSES,
            'priorities' => self::PRIORITIES,
        ]);
    }
}
