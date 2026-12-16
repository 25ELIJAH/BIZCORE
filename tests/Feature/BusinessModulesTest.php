<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Exceptions\BusinessRuleException;
use App\Livewire\Modules;
use App\Models\Agreement;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\FinanceEntry;
use App\Models\Product;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\RecurringInvoice;
use App\Models\SalaryRun;
use App\Models\Sale;
use App\Models\SupportTicket;
use App\Models\TimeLog;
use App\Services\PayrollService;
use App\Services\QuotationService;
use App\Services\RecurringInvoiceService;
use App\Services\SaleService;
use App\Services\StockService;
use App\Support\Tenancy\CurrentCompany;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class BusinessModulesTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        $this->company = Company::factory()->create();
        $this->actAs('company-administrator');
    }

    private function actAs(string $role, ?Company $company = null): void
    {
        $company ??= $this->company;
        $this->actingAs($this->userWithRole($role, $company));
        app(CurrentCompany::class)->set($company);
    }

    private function goods(int $stock = 10): Product
    {
        $p = Product::factory()->create(['selling_price' => 100])->refresh();
        app(StockService::class)->add($p, $stock, StockMovementType::Purchase, 5);

        return $p;
    }

    private function service(): Product
    {
        return Product::factory()->create(['selling_price' => 500, 'kind' => 'service'])->refresh();
    }

    private function quote(Product $product, int $qty = 2): Quotation
    {
        return app(QuotationService::class)->save([
            'customer_id' => Customer::factory()->create()->id, 'quote_date' => today()->toDateString(),
            'expiry_date' => today()->addWeek()->toDateString(), 'tax_rate' => 16, 'notes' => null,
            'items' => [['product_id' => $product->id, 'quantity' => (string) $qty, 'unit_price' => '100']],
        ]);
    }

    public function test_every_new_page_opens_for_an_administrator(): void
    {
        foreach (['quotations', 'recurring', 'transactions', 'projects', 'agreements', 'time-logs', 'payroll', 'support'] as $route) {
            $this->get(route($route))->assertOk();
        }
    }

    public function test_payroll_is_closed_to_people_without_access_to_salaries(): void
    {
        $this->actAs('sales-officer');
        $this->get(route('payroll'))->assertForbidden();
        Livewire::test(Modules\Payroll::class)->assertForbidden();
    }

    public function test_a_service_is_sold_and_cancelled_without_touching_stock(): void
    {
        $service = $this->service();
        $sale = app(SaleService::class)->create(['items' => [['product_id' => $service->id, 'quantity' => 3]]]);

        $this->assertSame('1500.00', $sale->subtotal);
        app(SaleService::class)->cancel($sale, 'mistake');
        $this->assertSame(0, $service->stockMovements()->count());
    }

    public function test_a_quotation_is_created_from_the_form(): void
    {
        $product = $this->goods();

        Livewire::test(Modules\Quotations::class)
            ->call('create')
            ->set('lines.0.product_id', $product->id)
            ->assertSet('lines.0.unit_price', '100.00')
            ->set('lines.0.quantity', '2')->set('taxRate', '16')
            ->call('save')->assertHasNoErrors();

        $quote = Quotation::sole();
        $this->assertSame('232.00', $quote->total);
        $this->assertSame('draft', $quote->status);
    }

    public function test_a_quote_moves_no_stock_until_it_is_invoiced_and_is_invoiced_only_once(): void
    {
        $product = $this->goods(10);
        $quote = $this->quote($product, 2);
        $this->assertEquals(10, (float) $product->refresh()->quantity);

        $sale = app(QuotationService::class)->convert($quote);
        $this->assertSame('232.00', $sale->total);
        $this->assertEquals(8, (float) $product->refresh()->quantity);
        $this->assertSame($sale->id, $quote->refresh()->sale_id);

        try {
            app(QuotationService::class)->convert($quote);
            $this->fail('A second invoice was created.');
        } catch (BusinessRuleException) {
            $this->assertSame(1, Sale::count());
        }
    }

    public function test_a_quote_that_cannot_be_filled_from_stock_creates_nothing(): void
    {
        $quote = $this->quote($this->goods(1), 5);

        Livewire::test(Modules\Quotations::class)->call('convert', $quote->id)->assertHasErrors('page');
        $this->assertSame(0, Sale::count());
        $this->assertNull($quote->refresh()->sale_id);
    }

    public function test_an_unanswered_quote_past_its_date_shows_as_expired(): void
    {
        $quote = $this->quote($this->goods());
        $quote->update(['expiry_date' => today()->subDay()]);

        $this->assertSame('expired', $quote->displayStatus());
    }

    public function test_a_recurring_invoice_is_created_only_when_due_and_the_date_moves_on(): void
    {
        $schedule = RecurringInvoice::create([
            'customer_id' => Customer::factory()->create()->id, 'name' => 'Hosting', 'frequency' => 'monthly',
            'next_date' => today(), 'anchor_day' => today()->day, 'tax_rate' => 0,
            'items' => [['product_id' => $this->service()->id, 'quantity' => '1', 'unit_price' => '500']],
        ]);

        $sale = app(RecurringInvoiceService::class)->generate($schedule);
        $this->assertSame('500.00', $sale->total);
        $this->assertTrue($schedule->refresh()->next_date->gt(today()));

        $this->expectException(BusinessRuleException::class);
        app(RecurringInvoiceService::class)->generate($schedule);
    }

    public function test_month_end_schedules_keep_their_day(): void
    {
        $service = app(RecurringInvoiceService::class);

        $feb = $service->after(Carbon::parse('2027-01-31'), 'monthly', 31);
        $this->assertSame('2027-02-28', $feb->toDateString());
        $this->assertSame('2027-03-31', $service->after($feb, 'monthly', 31)->toDateString());
        $this->assertSame('2027-04-30', $service->after(Carbon::parse('2027-01-31'), 'quarterly', 31)->toDateString());
    }

    public function test_payments_appear_under_transactions_and_voided_ones_do_not(): void
    {
        $sale = app(SaleService::class)->create([
            'items' => [['product_id' => $this->service()->id, 'quantity' => 1]], 'tax_rate' => 0,
            'payment' => ['amount' => '500', 'method' => 'cash', 'reference' => 'RCPT-7'],
        ]);

        Livewire::test(Modules\Transactions::class)->assertSee('RCPT-7');
        $sale->payments()->first()->forceFill(['voided_at' => now()])->save();
        Livewire::test(Modules\Transactions::class)->assertDontSee('RCPT-7');
    }

    public function test_projects_agreements_and_time_logs_can_be_recorded(): void
    {
        Livewire::test(Modules\Projects::class)->call('create')->set('form.name', 'Website rebuild')->set('form.budget', '90000')->call('save')->assertHasNoErrors();
        $project = Project::sole();
        $this->assertStringStartsWith('PRJ-', $project->code);

        Livewire::test(Modules\Agreements::class)->call('create')->set('form.title', 'Support contract')->set('form.project_id', $project->id)->set('form.value', '12000')->call('save')->assertHasNoErrors();
        $this->assertSame('12000.00', Agreement::sole()->value);

        Livewire::test(Modules\TimeLogs::class)->call('create')->set('form.project_id', $project->id)->set('form.hours', '2.5')->set('form.rate', '1000')->call('save')->assertHasNoErrors()->assertSee('2,500.00');
        $this->assertSame(1, TimeLog::count());
    }

    public function test_a_salary_run_goes_from_draft_to_paid_and_books_one_expense(): void
    {
        $employee = Employee::factory()->create();
        $employee->forceFill(['salary' => 50000, 'status' => 'active'])->save();

        $page = Livewire::test(Modules\Payroll::class)->call('create')->call('save')->assertHasNoErrors();
        $run = SalaryRun::with('items')->sole();
        $item = $run->items->first();

        $page->call('act', 'pay')->assertHasErrors('run'); // not approved yet
        $page->set("rows.{$item->id}.allowances", '5000')->set("rows.{$item->id}.deductions", '8000')
            ->call('act', 'approve')->assertHasNoErrors();
        $this->assertSame('47000.00', $item->refresh()->net);

        $page->call('act', 'pay')->assertHasNoErrors();
        $this->assertSame('paid', $run->refresh()->status);
        $this->assertSame('47000.00', (string) FinanceEntry::sole()->amount);

        $page->call('act', 'pay')->assertHasErrors('run');
        $page->call('act', 'void')->assertHasErrors('run');
        $this->assertSame(1, FinanceEntry::count());
    }

    public function test_deductions_cannot_exceed_pay(): void
    {
        $employee = Employee::factory()->create();
        $employee->forceFill(['salary' => 1000, 'status' => 'active'])->save();
        $run = app(PayrollService::class)->create(today()->startOfMonth()->toDateString(), today()->toDateString(), 'monthly');

        $this->expectException(BusinessRuleException::class);
        app(PayrollService::class)->saveItems($run, [$run->items()->first()->id => ['basic' => '1000', 'allowances' => '0', 'deductions' => '2000']]);
    }

    public function test_people_see_their_own_tickets_and_administrators_see_all(): void
    {
        $admin = auth()->user();
        $this->actAs('employee');
        Livewire::test(Modules\Support::class)->call('create')->set('form.subject', 'Printer is broken')->set('form.body', 'It will not print.')->call('save')->assertHasNoErrors();
        $ticket = SupportTicket::sole();

        $this->actAs('employee');
        Livewire::test(Modules\Support::class)->assertDontSee('Printer is broken');

        $this->actingAs($admin);
        Livewire::test(Modules\Support::class)->assertSee('Printer is broken')->call('open', $ticket->id)->call('setStatus', 'resolved');
        $this->assertSame('resolved', $ticket->refresh()->status);
    }

    public function test_another_companys_records_are_invisible_and_cannot_be_linked(): void
    {
        $quote = $this->quote($this->goods());
        $customer = Customer::factory()->create();

        $this->actAs('company-administrator', Company::factory()->create());

        $this->assertSame(0, Quotation::count());
        Livewire::test(Modules\Projects::class)->call('create')->set('form.name', 'Sneaky')->set('form.customer_id', $customer->id)->call('save')->assertHasErrors('form.customer_id');
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        app(QuotationService::class)->convert($quote);
    }
}
