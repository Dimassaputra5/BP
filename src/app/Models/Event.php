<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'created_by',
        'title',
        'slug',
        'theme',
        'description',
        'event_type',
        'start_date',
        'end_date',
        'location',
        'is_online',
        'meeting_url',
        'registration_fee',
        'quota',
        'banner_url',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'datetime',
            'end_date' => 'datetime',
            'is_online' => 'boolean',
            'registration_fee' => 'decimal:2',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(EventSchedule::class)->orderBy('sort_order')->orderBy('start_time');
    }

    public function committees(): HasMany
    {
        return $this->hasMany(EventCommittee::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(EventReview::class)->latest();
    }

    public function isPaid(): bool
    {
        return (float) $this->registration_fee > 0;
    }

    public function isConference(): bool
    {
        return $this->event_type === 'conference';
    }
}
