<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $enrollment_id
 * @property string $serial
 * @property CarbonImmutable $issued_on
 * @property int $issued_by
 * @property string|null $attendance_rate
 * @property string|null $override_reason
 */
class Certificate extends Model
{
    use Audited;

    protected $fillable = ['enrollment_id', 'serial', 'issued_on', 'issued_by', 'attendance_rate', 'override_reason'];

    protected function casts(): array
    {
        return [
            'issued_on' => 'immutable_date',
            'attendance_rate' => 'decimal:1',
        ];
    }

    /** @return BelongsTo<Enrollment, $this> */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    /** @return BelongsTo<User, $this> */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
