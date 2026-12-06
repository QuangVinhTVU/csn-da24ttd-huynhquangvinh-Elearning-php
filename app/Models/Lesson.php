<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['classroom_id', 'title', 'content', 'video_name', 'video_mime', 'video_size', 'video_data'])]
#[Hidden(['video_data'])]
class Lesson extends Model
{
    public const METADATA_COLUMNS = [
        'id', 'classroom_id', 'title', 'content', 'video_name',
        'video_mime', 'video_size', 'created_at', 'updated_at',
    ];

    protected $table = 'bai_giang';

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class)->orderBy('id');
    }

    public function completedStudents(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'tien_do_bai_giang', 'lesson_id', 'student_id')
            ->withTimestamps();
    }

    public function isCompletedBy(User $user): bool
    {
        if ($this->relationLoaded('completedStudents')) {
            return $this->completedStudents->contains('id', $user->id);
        }

        return $this->completedStudents()->where('nguoi_dung.id', $user->id)->exists();
    }

    public function hasVideo(): bool
    {
        return $this->video_name !== null || $this->video_size > 0;
    }

    public function isManagedBy(User $user): bool
    {
        return $this->classroom->isManagedBy($user);
    }

    public function isAccessibleBy(User $user): bool
    {
        return $this->classroom->isAccessibleBy($user);
    }
}
