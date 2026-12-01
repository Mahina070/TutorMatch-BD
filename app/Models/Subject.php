<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Subject extends Model
{
    protected $fillable = ['name'];

    public function tutorProfiles(): BelongsToMany
    {
        return $this->belongsToMany(TutorProfile::class);
    }

    public function requirements(): BelongsToMany
    {
        return $this->belongsToMany(TuitionRequirement::class, 'subject_tuition_requirement');
    }
}
