<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TutorProfile extends Model
{
    protected $fillable = [
        'user_id', 'education', 'bio', 'experience_years', 'monthly_fee',
        'teaching_modes', 'available_times', 'verification_status',
        'verification_note', 'submitted_at', 'verified_at', 'verified_by',
    ];

    protected function casts(): array
    {
        return [
            'teaching_modes' => 'array',
            'available_times' => 'array',
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class);
    }

    public function gradeLevels(): BelongsToMany
    {
        return $this->belongsToMany(GradeLevel::class);
    }

    public function areas(): BelongsToMany
    {
        return $this->belongsToMany(Area::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /** Verified tutors whose account is active: the only ones shown publicly / matched. */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('verification_status', 'approved')
            ->whereHas('user', fn ($u) => $u->where('status', 'active'));
    }

    /** Adds $profile->rating_avg (average of published reviews, null if none). */
    public function scopeWithRating(Builder $query): Builder
    {
        return $query->withAvg(
            ['reviews as rating_avg' => fn ($r) => $r->where('status', 'published')],
            'rating'
        );
    }
}
