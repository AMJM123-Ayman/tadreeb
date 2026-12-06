<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Models\Concerns\HasBilingualName;
use Database\Factories\RoomFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string|null $name_en
 * @property int $capacity
 * @property bool $is_active
 */
class Room extends Model
{
    /** @use HasFactory<RoomFactory> */
    use Audited, HasBilingualName, HasFactory;

    protected $fillable = ['name', 'name_en', 'capacity', 'is_active'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
