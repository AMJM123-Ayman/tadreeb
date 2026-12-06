<?php

namespace App\Models;

use App\Enums\CourseStatus;
use App\Enums\CourseType;
use App\Enums\EnrollmentStatus;
use App\Enums\SessionStatus;
use App\Models\Concerns\Audited;
use App\Models\Concerns\HasBilingualName;
use Carbon\CarbonImmutable;
use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $title
 * @property string|null $title_en
 * @property CourseType $type
 * @property CourseStatus $status
 * @property int $trainer_id
 * @property int $room_id
 * @property string $fee
 * @property int $max_seats
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable $ends_on
 */
class Course extends Model
{
    /** @use HasFactory<CourseFactory> */
    use Audited, HasBilingualName, HasFactory, SoftDeletes;

    protected $fillable = ['title', 'title_en', 'type', 'trainer_id', 'room_id', 'fee', 'max_seats', 'starts_on', 'ends_on', 'status'];

    protected function casts(): array
    {
        return [
            'type' => CourseType::class,
            'status' => CourseStatus::class,
            'fee' => 'decimal:2',
            'max_seats' => 'integer',
            'starts_on' => 'immutable_date',
            'ends_on' => 'immutable_date',
        ];
    }

    /** @return BelongsTo<Trainer, $this> */
    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class);
    }

    /** @return BelongsTo<Room, $this> */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /** @return HasMany<CourseSlot, $this> */
    public function slots(): HasMany
    {
        return $this->hasMany(CourseSlot::class)->orderBy('weekday')->orderBy('starts_at');
    }

    /** @return HasMany<CourseSession, $this> */
    public function sessions(): HasMany
    {
        return $this->hasMany(CourseSession::class);
    }

    /** @return HasMany<Enrollment, $this> */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function activeEnrollmentsCount(): int
    {
        return $this->enrollments()->where('status', EnrollmentStatus::Active)->count();
    }

    /**
     * Held sessions out of all sessions that were not cancelled.
     */
    public function progressPercent(): int
    {
        $sessions = $this->sessions()->where('status', '!=', SessionStatus::Cancelled)->get();

        if ($sessions->isEmpty()) {
            return 0;
        }

        $held = $sessions->filter(fn (CourseSession $session) => $session->isHeld())->count();

        return (int) floor($held * 100 / $sessions->count());
    }
}
