<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Application extends Model
{
    protected $fillable = [
        'tuition_requirement_id', 'tutor_profile_id', 'initiated_by', 'message', 'status', 'decided_at',
    ];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime'];
    }

    public function requirement(): BelongsTo
    {
        return $this->belongsTo(TuitionRequirement::class, 'tuition_requirement_id');
    }

    public function tutorProfile(): BelongsTo
    {
        return $this->belongsTo(TutorProfile::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }
}
