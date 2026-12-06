<?php

namespace App\Models;

use App\Enums\SessionStatus;
use App\Models\Concerns\HasClockTimes;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $course_id
 * @property int $room_id
 * @property int $trainer_id
 * @property CarbonImmutable $date
 * @property string $starts_at
 * @property string $ends_at
 * @property SessionStatus $status
 * @property string|null $note
 */
class CourseSession extends Model
{
    use HasClockTimes;

    protected $fillable = ['course_id', 'room_id', 'trainer_id', 'date', 'starts_at', 'ends_at', 'status', 'note'];

    protected $attributes = ['status' => 'scheduled'];

    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'status' => SessionStatus::class,
        ];
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class)->withTrashed();
    }

    /** @return BelongsTo<Room, $this> */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /** @return BelongsTo<Trainer, $this> */
    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class);
    }

    /** @return HasMany<Attendance, $this> */
    public function attendance(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function endsAtMoment(): CarbonImmutable
    {
        return $this->date->setTimeFromTimeString($this->ends_at);
    }

    /**
     * Held once attendance is saved (status held), or once the end time has
     * passed for a session that was not cancelled.
     */
    public function isHeld(): bool
    {
        return match ($this->status) {
            SessionStatus::Held => true,
            SessionStatus::Cancelled => false,
            SessionStatus::Scheduled => $this->endsAtMoment()->lte(CarbonImmutable::now()),
        };
    }
}
