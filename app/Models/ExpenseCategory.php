<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Models\Concerns\HasBilingualName;
use Database\Factories\ExpenseCategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string|null $name_en
 * @property bool $is_active
 */
class ExpenseCategory extends Model
{
    /** @use HasFactory<ExpenseCategoryFactory> */
    use Audited, HasBilingualName, HasFactory;

    protected $fillable = ['name', 'name_en', 'is_active'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return HasMany<PaymentVoucher, $this> */
    public function vouchers(): HasMany
    {
        return $this->hasMany(PaymentVoucher::class);
    }
}
