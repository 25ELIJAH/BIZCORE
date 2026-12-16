<?php

namespace App\Livewire\Modules;

use App\Exceptions\BusinessRuleException;
use App\Models\SalaryRun;
use App\Services\PayrollService;
use App\Support\Money;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Payroll')]
class Payroll extends Component
{
    use WithPagination;

    public const PERMISSION = 'employees.view_sensitive';

    #[Url]
    public string $filter = 'all';

    public bool $showForm = false;

    public string $periodStart = '';

    public string $periodEnd = '';

    public string $frequency = 'monthly';

    public ?int $openId = null;

    /** @var array<int, array{basic: string, allowances: string, deductions: string}> */
    public array $rows = [];

    public function mount(): void
    {
        $this->authorize(self::PERMISSION);
    }

    public function updating(string $property): void
    {
        if ($property === 'filter') {
            $this->resetPage();
        }
    }

    public function create(): void
    {
        $this->authorize(self::PERMISSION);
        $this->resetValidation();
        $this->periodStart = today()->startOfMonth()->toDateString();
        $this->periodEnd = today()->endOfMonth()->toDateString();
        $this->frequency = 'monthly';
        $this->showForm = true;
    }

    public function closeModal(): void
    {
        $this->showForm = false;
        $this->openId = null;
        $this->rows = [];
    }

    public function save(PayrollService $payroll): void
    {
        $this->authorize(self::PERMISSION);
        $this->validate([
            'periodStart' => ['required', 'date'],
            'periodEnd' => ['required', 'date', 'after_or_equal:periodStart'],
            'frequency' => ['required', Rule::in(['weekly', 'biweekly', 'monthly'])],
        ]);

        try {
            $run = $payroll->create($this->periodStart, $this->periodEnd, $this->frequency);
        } catch (BusinessRuleException $e) {
            $this->addError('form', $e->getMessage());

            return;
        }
        $this->showForm = false;
        $this->open($run->id);
    }

    public function open(int $id): void
    {
        $this->authorize(self::PERMISSION);
        $run = SalaryRun::with('items')->findOrFail($id);
        $this->resetValidation();
        $this->openId = $run->id;
        $this->rows = $run->items->mapWithKeys(fn ($i) => [$i->id => ['basic' => (string) $i->basic, 'allowances' => (string) $i->allowances, 'deductions' => (string) $i->deductions]])->all();
    }

    public function act(string $action, PayrollService $payroll): void
    {
        $this->authorize(self::PERMISSION);
        $this->resetValidation();
        abort_unless(in_array($action, ['save', 'approve', 'pay', 'void'], true) && $this->openId, 422);
        $run = SalaryRun::findOrFail($this->openId);

        try {
            match ($action) {
                'save' => $payroll->saveItems($run, $this->rows),
                'approve' => $this->saveAndApprove($payroll, $run),
                'pay' => $payroll->markPaid($run),
                'void' => $payroll->void($run),
            };
        } catch (BusinessRuleException $e) {
            $this->addError('run', $e->getMessage());

            return;
        }
        $this->open($run->id);
    }

    private function saveAndApprove(PayrollService $payroll, SalaryRun $run): void
    {
        \Illuminate\Support\Facades\DB::transaction(function () use ($payroll, $run) {
            $payroll->saveItems($run, $this->rows);
            $payroll->approve($run);
        });
    }

    public function render()
    {
        $currency = app(CurrentCompany::class)->get()->currency;
        $month = '0.00';
        foreach (SalaryRun::with('items')->whereIn('status', ['approved', 'paid'])->whereDate('period_end', '>=', today()->startOfMonth()->toDateString())->whereDate('period_end', '<=', today()->endOfMonth()->toDateString())->get() as $r) {
            foreach ($r->items as $i) {
                $month = Money::add($month, (string) $i->net);
            }
        }

        return view('livewire.modules.payroll', [
            'runs' => SalaryRun::withCount('items')->withSum('items as net_total', 'net')
                ->when($this->filter !== 'all', fn ($q) => $q->where('status', $this->filter))
                ->latest('id')->paginate(15),
            'run' => $this->openId ? SalaryRun::with('items')->find($this->openId) : null,
            'currency' => $currency,
            'stats' => [
                'Total runs' => SalaryRun::count(),
                'Awaiting approval' => SalaryRun::where('status', 'draft')->count(),
                'Approved, awaiting payment' => SalaryRun::where('status', 'approved')->count(),
                'Net pay this month' => $currency.' '.number_format((float) $month, 2),
            ],
        ]);
    }
}
