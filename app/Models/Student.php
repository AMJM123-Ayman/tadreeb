<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Models\Concerns\HasBilingualName;
use App\Support\Phone;
use Carbon\CarbonImmutable;
use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $name
 * @property string|null $name_en
 * @property string $phone
 * @property string|null $email
 * @property string|null $national_id
 * @property CarbonImmutable|null $birth_date
 * @property string|null $address
 * @property bool $is_active
 */
class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use Audited, HasBilingualName, HasFactory, SoftDeletes;

    protected $fillable = ['name', 'name_en', 'phone', 'email', 'national_id', 'birth_date', 'address', 'is_active'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return [
            'birth_date' => 'immutable_date',
            'is_active' => 'boolean',
        ];
    }

    /** @return Attribute<string, string> */
    protected function phone(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => Phone::normalize($value));
    }

    /** @return HasMany<Enrollment, $this> */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /** @return HasMany<ReceiptVoucher, $this> */
    public function receipts(): HasMany
    {
        return $this->hasMany(ReceiptVoucher::class);
    }

    /** @return HasMany<Application, $this> */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }
}
