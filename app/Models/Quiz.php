<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['classroom_id', 'title', 'duration_minutes', 'is_open'])]
class Quiz extends Model
{
    protected $table = 'bai_kiem_tra';

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class)->orderByDesc('created_at');
    }

    public function submissionBy(User $user): ?Submission
    {
        return $this->submissions()->where('student_id', $user->id)->first();
    }

    public function isManagedBy(User $user): bool
    {
        return $this->classroom->isManagedBy($user);
    }

    public function isAccessibleBy(User $user): bool
    {
        return $this->classroom->isAccessibleBy($user);
    }

    protected function casts(): array
    {
        return [
            'is_open' => 'boolean',
        ];
    }
}
