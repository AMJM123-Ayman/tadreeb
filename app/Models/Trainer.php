<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Models\Concerns\HasBilingualName;
use Database\Factories\TrainerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $name
 * @property string|null $name_en
 * @property string|null $phone
 * @property string|null $specialty
 * @property int|null $user_id
 * @property bool $is_active
 */
class Trainer extends Model
{
    /** @use HasFactory<TrainerFactory> */
    use Audited, HasBilingualName, HasFactory;

    protected $fillable = ['name', 'name_en', 'phone', 'specialty', 'user_id', 'is_active'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
