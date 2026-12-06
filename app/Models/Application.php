<?php

namespace App\Models;

use App\Enums\ApplicationSource;
use App\Enums\ApplicationStatus;
use App\Models\Concerns\Audited;
use App\Support\Phone;
use Database\Factories\ApplicationFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $phone
 * @property string|null $email
 * @property int|null $course_id
 * @property ApplicationSource $source
 * @property ApplicationStatus $status
 * @property int|null $student_id
 */
class Application extends Model
{
    /** @use HasFactory<ApplicationFactory> */
    use Audited, HasFactory;

    protected $fillable = ['name', 'phone', 'email', 'course_id', 'source', 'status', 'student_id'];

    protected $attributes = ['status' => 'new'];

    protected function casts(): array
    {
        return [
            'source' => ApplicationSource::class,
            'status' => ApplicationStatus::class,
        ];
    }

    /** @return Attribute<string, string> */
    protected function phone(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => Phone::normalize($value));
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class)->withTrashed();
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    /** @return HasMany<ApplicationNote, $this> */
    public function notes(): HasMany
    {
        return $this->hasMany(ApplicationNote::class)->latest('id');
    }
}
