<?php

namespace App\Livewire\Concerns;

use App\Models\Product;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Validation\Rule;

/** Product lines shared by the quotation and recurring-invoice forms. */
trait HasLineItems
{
    /** @var list<array{product_id: mixed, quantity: string, unit_price: string}> */
    public array $lines = [];

    public function addLine(): void
    {
        $this->lines[] = ['product_id' => '', 'quantity' => '1', 'unit_price' => ''];
    }

    public function removeLine(int $i): void
    {
        unset($this->lines[$i]);
        $this->lines = array_values($this->lines);
    }

    public function updatedLines(mixed $value, ?string $key = null): void
    {
        if ($key !== null && str_ends_with($key, '.product_id') && $value) {
            $price = Product::whereKey($value)->value('selling_price');
            if ($price !== null) {
                $this->lines[(int) $key]['unit_price'] = (string) $price;
            }
        }
    }

    /** @return array<string, mixed> */
    protected function lineRules(): array
    {
        return [
            'lines' => ['required', 'array', 'min:1', 'max:100'],
            'lines.*.product_id' => ['required', Rule::exists('products', 'id')->where('company_id', app(CurrentCompany::class)->id())->whereNull('deleted_at')],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0', 'max:9999999999'],
        ];
    }
}
