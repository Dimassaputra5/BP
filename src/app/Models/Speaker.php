<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Speaker extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'photo_url',
        'institution',
        'position',
        'short_bio',
    ];

    public function schedules(): HasMany
    {
        return $this->hasMany(EventSchedule::class);
    }
}
