<?php

namespace App\Models;

use App\Models\Concerns\HasClockTimes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $course_id
 * @property int $weekday
 * @property string $starts_at
 * @property string $ends_at
 */
class CourseSlot extends Model
{
    use HasClockTimes;

    protected $fillable = ['weekday', 'starts_at', 'ends_at'];

    protected function casts(): array
    {
        return ['weekday' => 'integer'];
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
