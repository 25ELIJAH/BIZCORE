<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\RecurringInvoice;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class RecurringInvoiceService
{
    public const FREQUENCIES = ['weekly' => 'Every week', 'monthly' => 'Every month', 'quarterly' => 'Every 3 months', 'yearly' => 'Every year'];

    public function __construct(private SaleService $sales) {}

    /** Creates the invoice that is due and moves the schedule on by one period. Refused until the date arrives. */
    public function generate(RecurringInvoice $schedule): Sale
    {
        return DB::transaction(function () use ($schedule) {
            $locked = RecurringInvoice::query()->lockForUpdate()->findOrFail($schedule->id);
            if (! $locked->is_active) {
                throw new BusinessRuleException('This schedule is paused.');
            }
            if ($locked->next_date->gt(today())) {
                throw new BusinessRuleException('The next invoice is not due until '.$locked->next_date->format('d M Y').'.');
            }

            $sale = $this->sales->create([
                'customer_id' => $locked->customer_id,
                'tax_rate' => $locked->tax_rate,
                'notes' => $locked->name,
                'items' => $locked->items,
            ]);
            $locked->update(['next_date' => $this->after($locked->next_date, $locked->frequency, $locked->anchor_day), 'last_sale_id' => $sale->id]);

            return $sale;
        });
    }

    /** The following due date. Month-based schedules keep their day of the month (31 Jan, 28 Feb, 31 Mar). */
    public function after(Carbon $date, string $frequency, int $anchorDay): Carbon
    {
        if ($frequency === 'weekly') {
            return $date->copy()->addWeek();
        }
        $months = ['monthly' => 1, 'quarterly' => 3, 'yearly' => 12][$frequency];
        $next = $date->copy()->startOfMonth()->addMonthsNoOverflow($months);

        return $next->day(min($anchorDay, $next->daysInMonth));
    }
}
