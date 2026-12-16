<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class Quotation extends Model
{
    use BelongsToCompany;

    protected $guarded = ['id', 'company_id'];

    protected function casts(): array
    {
        return ['quote_date' => 'date', 'expiry_date' => 'date', 'items' => 'array', 'subtotal' => 'decimal:2', 'tax_rate' => 'decimal:2', 'tax_amount' => 'decimal:2', 'total' => 'decimal:2'];
    }

    public function customer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function sale(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /** What the screens show: an unanswered quote past its expiry date is "expired". */
    public function displayStatus(): string
    {
        return in_array($this->status, ['draft', 'sent'], true) && $this->expiry_date->lt(today()) ? 'expired' : $this->status;
    }
}
