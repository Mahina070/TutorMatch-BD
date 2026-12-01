<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    protected $fillable = ['user_id', 'action', 'details'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Shortcut: ActivityLog::record($adminId, 'tutor.approved', 'Rafiq Ahmed'); */
    public static function record(?int $userId, string $action, ?string $details = null): self
    {
        return static::create(['user_id' => $userId, 'action' => $action, 'details' => $details]);
    }
}
