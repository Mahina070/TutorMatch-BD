<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TuitionRequirement extends Model
{
    // subject_id stores the first selected subject for legacy API compatibility.
    protected $fillable = [
        'user_id', 'subject_id', 'grade_level_id', 'area_id', 'budget_min', 'budget_max',
        'preferred_times', 'teaching_mode', 'min_experience_years', 'notes', 'status',
    ];

    protected function casts(): array
    {
        return ['preferred_times' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'subject_tuition_requirement');
    }

    public function gradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }
}
