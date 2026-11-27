<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssignmentSubmission extends Model
{
    protected $guarded = [];

    protected $casts = [
        'evaluated_at' => 'datetime',
    ];

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withDefault(fn ($user) => $user->forceFill(User::DELETED));
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Content::class, 'assignment_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id')->withDefault(fn ($user) => $user->forceFill(User::DELETED));
    }
}
