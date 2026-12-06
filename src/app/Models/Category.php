<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'name_id',
        'name_en',
        'description',
    ];

    protected $appends = ['localized_name'];

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function getLocalizedNameAttribute(): string
    {
        return app()->getLocale() === 'en' ? $this->name_en : $this->name_id;
    }
}
