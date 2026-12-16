<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Employee;
use App\Models\FinanceCategory;
use App\Models\SalaryRun;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/** Salary runs: draft (amounts editable) -> approved (locked) -> paid (booked as an expense). */
class PayrollService
{
    public function __construct(private DocumentNumberService $numbers, private FinanceService $finance, private ActivityLogger $log) {}

    public function create(string $start, string $end, string $frequency): SalaryRun
    {
        return DB::transaction(function () use ($start, $end, $frequency) {
            $employees = Employee::where('status', Employee::ACTIVE)->orderBy('first_name')->get();
            if ($employees->isEmpty()) {
                throw new BusinessRuleException('Add at least one active employee first.');
            }

            $run = SalaryRun::create(['number' => $this->numbers->next('salary_run', 'PAY'), 'period_start' => $start, 'period_end' => $end, 'frequency' => $frequency, 'status' => 'draft']);
            foreach ($employees as $e) {
                $basic = Money::round((string) ($e->salary ?? 0));
                $run->items()->create(['employee_id' => $e->id, 'employee_name' => $e->fullName(), 'basic' => $basic, 'net' => $basic]);
            }
            $this->log->log('payroll.created', $run, ['number' => $run->number]);

            return $run;
        });
    }

    /** @param array<int, array{basic: mixed, allowances: mixed, deductions: mixed}> $rows keyed by item id */
    public function saveItems(SalaryRun $run, array $rows): void
    {
        DB::transaction(function () use ($run, $rows) {
            $locked = $this->lock($run, ['draft'], 'Only a draft salary run can be edited.');
            foreach ($locked->items as $item) {
                if (! isset($rows[$item->id])) {
                    continue;
                }
                $v = [];
                foreach (['basic', 'allowances', 'deductions'] as $k) {
                    $raw = (string) ($rows[$item->id][$k] ?? '0');
                    if (! preg_match('/^\d{1,12}(\.\d+)?$/', $raw)) {
                        throw new BusinessRuleException("Enter a valid amount for {$item->employee_name}.");
                    }
                    $v[$k] = Money::round($raw);
                }
                $net = Money::sub(Money::add($v['basic'], $v['allowances']), $v['deductions']);
                if (Money::compare($net, '0.00') < 0) {
                    throw new BusinessRuleException("Deductions for {$item->employee_name} are more than their pay.");
                }
                $item->update($v + ['net' => $net]);
            }
        });
    }

    public function approve(SalaryRun $run): void
    {
        DB::transaction(function () use ($run) {
            $locked = $this->lock($run, ['draft'], 'Only a draft salary run can be approved.');
            $locked->update(['status' => 'approved']);
            $this->log->log('payroll.approved', $locked, ['number' => $locked->number]);
        });
    }

    public function markPaid(SalaryRun $run): void
    {
        DB::transaction(function () use ($run) {
            $locked = $this->lock($run, ['approved'], 'Approve the salary run before marking it paid.');
            $total = '0.00';
            foreach ($locked->items as $item) {
                $total = Money::add($total, (string) $item->net);
            }
            $category = $this->finance->systemCategory(FinanceCategory::EXPENSE, 'Salaries and wages');
            $entry = $this->finance->recordManual(['category_id' => $category->id, 'amount' => $total, 'entry_date' => today()->toDateString(), 'description' => "Payroll {$locked->number}", 'reference' => $locked->number]);
            $locked->update(['status' => 'paid', 'paid_at' => now(), 'finance_entry_id' => $entry->id]);
            $this->log->log('payroll.paid', $locked, ['number' => $locked->number]);
        });
    }

    public function void(SalaryRun $run): void
    {
        DB::transaction(function () use ($run) {
            $locked = $this->lock($run, ['draft', 'approved'], 'A paid salary run cannot be voided.');
            $locked->update(['status' => 'void']);
            $this->log->log('payroll.voided', $locked, ['number' => $locked->number]);
        });
    }

    private function lock(SalaryRun $run, array $allowed, string $message): SalaryRun
    {
        $locked = SalaryRun::query()->lockForUpdate()->with('items')->findOrFail($run->id);
        if (! in_array($locked->status, $allowed, true)) {
            throw new BusinessRuleException($message);
        }

        return $locked;
    }
}
