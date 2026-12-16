<?php

namespace App\Livewire\Modules;

use App\Models\Employee;
use App\Models\Product;
use App\Models\Project;
use App\Models\TimeLog;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Time logs')]
class TimeLogs extends Component
{
    use WithPagination;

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
        if ($property === 'filter') {
            $this->resetPage();
        }
    }

    public function create(): void
    {
        $this->authorize('customers.manage');
        $this->resetValidation();
        $this->editingId = null;
        $this->form = ['project_id' => '', 'employee_id' => '', 'product_id' => '', 'work_date' => today()->toDateString(), 'hours' => '1', 'rate' => '0', 'billable' => true, 'description' => ''];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->authorize('customers.manage');
        $t = TimeLog::findOrFail($id);
        $this->resetValidation();
        $this->editingId = $t->id;
        $this->form = ['project_id' => $t->project_id ?? '', 'employee_id' => $t->employee_id ?? '', 'product_id' => $t->product_id ?? '', 'work_date' => $t->work_date->toDateString(), 'hours' => (string) $t->hours, 'rate' => (string) $t->rate, 'billable' => $t->billable, 'description' => (string) $t->description];
        $this->showForm = true;
    }

    public function closeModal(): void
    {
        $this->showForm = false;
    }

    public function save(): void
    {
        $this->authorize('customers.manage');
        foreach (['project_id', 'employee_id', 'product_id', 'description'] as $k) {
            $this->form[$k] = ($this->form[$k] ?? '') === '' ? null : $this->form[$k];
        }
        $company = app(CurrentCompany::class)->id();
        $data = $this->validate([
            'form.project_id' => ['nullable', Rule::exists('projects', 'id')->where('company_id', $company)],
            'form.employee_id' => ['nullable', Rule::exists('employees', 'id')->where('company_id', $company)],
            'form.product_id' => ['nullable', Rule::exists('products', 'id')->where('company_id', $company)->where('kind', 'service')],
            'form.work_date' => ['required', 'date'],
            'form.hours' => ['required', 'numeric', 'gt:0', 'max:999'],
            'form.rate' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'form.billable' => ['boolean'],
            'form.description' => ['nullable', 'string', 'max:255'],
        ], [], ['form.work_date' => 'date', 'form.hours' => 'hours', 'form.rate' => 'hourly rate'])['form'];

        $this->editingId ? TimeLog::findOrFail($this->editingId)->update($data) : TimeLog::create($data);
        $this->showForm = false;
    }

    public function delete(int $id): void
    {
        $this->authorize('customers.manage');
        TimeLog::findOrFail($id)->delete();
    }

    public function render()
    {
        $base = fn () => TimeLog::query()
            ->when($this->filter === 'billable', fn ($q) => $q->where('billable', true))
            ->when($this->filter === 'non_billable', fn ($q) => $q->where('billable', false))
            ->when($this->filter === 'week', fn ($q) => $q->whereDate('work_date', '>=', today()->startOfWeek()->toDateString()))
            ->when($this->filter === 'month', fn ($q) => $q->whereDate('work_date', '>=', today()->startOfMonth()->toDateString()));
        $currency = app(CurrentCompany::class)->get()->currency;

        return view('livewire.modules.time-logs', [
            'logs' => $base()->with(['project', 'employee', 'product'])->latest('work_date')->latest('id')->paginate(20),
            'stats' => [
                'Total hours' => number_format((float) $base()->sum('hours'), 2),
                'Billable hours' => number_format((float) $base()->where('billable', true)->sum('hours'), 2),
                'Billable amount' => $currency.' '.number_format((float) $base()->where('billable', true)->selectRaw('COALESCE(SUM(hours * rate), 0) as t')->value('t'), 2),
            ],
            'currency' => $currency,
            'projects' => Project::orderBy('name')->get(['id', 'name']),
            'employees' => Employee::where('status', Employee::ACTIVE)->orderBy('first_name')->get(['id', 'first_name', 'last_name']),
            'services' => Product::where('kind', 'service')->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
