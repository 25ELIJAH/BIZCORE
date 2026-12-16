<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class SalaryRunItem extends Model
{
    use BelongsToCompany;

    protected $guarded = ['id', 'company_id'];

    protected function casts(): array
    {
        return ['basic' => 'decimal:2', 'allowances' => 'decimal:2', 'deductions' => 'decimal:2', 'net' => 'decimal:2'];
    }
}
