<?php

namespace App\Models;

use App\Enums\EnrollmentStatus;
use App\Models\Concerns\Audited;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $student_id
 * @property int $course_id
 * @property CarbonImmutable $enrolled_on
 * @property EnrollmentStatus $status
 */
class Enrollment extends Model
{
    use Audited;

    protected $fillable = ['student_id', 'course_id', 'enrolled_on', 'status'];

    protected function casts(): array
    {
        return [
            'enrolled_on' => 'immutable_date',
            'status' => EnrollmentStatus::class,
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class)->withTrashed();
    }

    public function attendance(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function certificate(): HasOne
    {
        return $this->hasOne(Certificate::class);
    }

    public function due(): HasOne
    {
        return $this->hasOne(Due::class);
    }
}
