<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Area extends Model
{
    protected $fillable = ['name'];

    public function neighbors(): BelongsToMany
    {
        return $this->belongsToMany(Area::class, 'area_neighbors', 'area_id', 'neighbor_id');
    }

    public function tutorProfiles(): BelongsToMany
    {
        return $this->belongsToMany(TutorProfile::class);
    }

    public function requirements(): HasMany
    {
        return $this->hasMany(TuitionRequirement::class);
    }
}
