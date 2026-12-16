<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\Sale;
use App\Support\Money;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Quotes reserve nothing and move no stock. Converting an accepted one goes through SaleService like any other sale. */
class QuotationService
{
    public function __construct(private DocumentNumberService $numbers, private SaleService $sales, private ActivityLogger $log) {}

    /** @param array{customer_id: ?int, quote_date: string, expiry_date: string, tax_rate: string|int|float, notes: ?string, items: list<array>} $data */
    public function save(array $data, ?Quotation $quote = null): Quotation
    {
        return DB::transaction(function () use ($data, $quote) {
            if ($quote) {
                $quote = Quotation::query()->lockForUpdate()->findOrFail($quote->id);
                if ($quote->sale_id || $quote->status === 'accepted') {
                    throw new BusinessRuleException('An accepted or invoiced quotation cannot be edited.');
                }
            }

            $items = [];
            $subtotal = $vatable = '0.00';
            foreach ($data['items'] as $line) {
                $product = Product::where('is_active', true)->find($line['product_id'])
                    ?? throw new BusinessRuleException('One of the items is no longer available.');
                $price = Money::round((string) $line['unit_price']);
                $amount = Money::mul((string) $line['quantity'], $price);
                $items[] = ['product_id' => $product->id, 'name' => $product->name, 'quantity' => (string) $line['quantity'], 'unit_price' => $price, 'line_total' => $amount];
                $subtotal = Money::add($subtotal, $amount);
                if ($product->tax_type === 'standard') {
                    $vatable = Money::add($vatable, $amount);
                }
            }
            if ($items === []) {
                throw new BusinessRuleException('Add at least one item.');
            }

            $tax = Money::mul($vatable, bcdiv((string) $data['tax_rate'], '100', 6));
            $quote ??= new Quotation(['number' => $this->numbers->next('quotation', 'QUO'), 'user_id' => Auth::id(), 'status' => 'draft']);
            $quote->fill([
                'customer_id' => $data['customer_id'], 'quote_date' => $data['quote_date'], 'expiry_date' => $data['expiry_date'],
                'notes' => $data['notes'], 'items' => $items, 'subtotal' => $subtotal, 'tax_rate' => $data['tax_rate'],
                'tax_amount' => $tax, 'total' => Money::add($subtotal, $tax),
            ])->save();
            $this->log->log('quotation.saved', $quote, ['number' => $quote->number]);

            return $quote;
        });
    }

    public function setStatus(Quotation $quote, string $status): void
    {
        if (! in_array($status, ['draft', 'sent', 'accepted', 'declined'], true)) {
            throw new BusinessRuleException('Unknown status.');
        }
        DB::transaction(function () use ($quote, $status) {
            $locked = Quotation::query()->lockForUpdate()->findOrFail($quote->id);
            if ($locked->sale_id) {
                throw new BusinessRuleException('This quotation has already been invoiced.');
            }
            $locked->update(['status' => $status]);
            $this->log->log('quotation.'.$status, $locked, ['number' => $locked->number]);
        });
    }

    public function convert(Quotation $quote): Sale
    {
        return DB::transaction(function () use ($quote) {
            $locked = Quotation::query()->lockForUpdate()->findOrFail($quote->id);
            if ($locked->sale_id) {
                throw new BusinessRuleException('This quotation has already been invoiced.');
            }
            if ($locked->status === 'declined') {
                throw new BusinessRuleException('A declined quotation cannot be invoiced.');
            }

            $sale = $this->sales->create([
                'customer_id' => $locked->customer_id,
                'tax_rate' => $locked->tax_rate,
                'notes' => "From quotation {$locked->number}",
                'items' => array_map(fn ($i) => ['product_id' => $i['product_id'], 'quantity' => $i['quantity'], 'unit_price' => $i['unit_price']], $locked->items),
            ]);
            $locked->update(['status' => 'accepted', 'sale_id' => $sale->id]);

            return $sale;
        });
    }
}
