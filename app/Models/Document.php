<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['classroom_id', 'lesson_id', 'title', 'original_name', 'mime_type', 'file_size', 'file_data'])]
#[Hidden(['file_data'])]
class Document extends Model
{
    public const METADATA_COLUMNS = [
        'id', 'classroom_id', 'lesson_id', 'title', 'original_name',
        'mime_type', 'file_size', 'created_at', 'updated_at',
    ];

    protected $table = 'tai_lieu';

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'classroom_id');
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class, 'lesson_id');
    }

    public function ownerClassroom(): Classroom
    {
        return $this->classroom ?? $this->lesson->classroom;
    }

    public function isManagedBy(User $user): bool
    {
        return $this->ownerClassroom()->isManagedBy($user);
    }

    public function isAccessibleBy(User $user): bool
    {
        return $this->ownerClassroom()->isAccessibleBy($user);
    }
}
