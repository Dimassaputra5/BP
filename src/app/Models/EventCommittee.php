<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventCommittee extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'name',
        'committee_role',
        'institution',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
