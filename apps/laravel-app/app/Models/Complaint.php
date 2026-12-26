<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Complaint extends Model
{
    protected $fillable = [
        'tenancy_id',
        'room_id',
        'title',
        'description',
        'photo_path',
        'status',
    ];

    public function tenancy(): BelongsTo
    {
        return $this->belongsTo(Tenancy::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}