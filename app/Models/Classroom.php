<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['teacher_id', 'name', 'description', 'outcomes', 'category_id', 'code', 'visibility', 'enrollment_password'])]
#[Hidden(['enrollment_password'])]
class Classroom extends Model
{
    protected $table = 'khoa_hoc';

    public const VISIBILITY_PUBLIC = 'public';

    public const VISIBILITY_PRIVATE = 'private';

    private const DEFAULT_CATEGORY = [
        'label' => 'Chưa phân loại',
        'icon' => 'fa-solid fa-book-open',
        'gradient' => 'linear-gradient(135deg, #1e3c72, #2a5298)',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function categoryLabel(): string
    {
        return $this->category?->name ?? self::DEFAULT_CATEGORY['label'];
    }

    public function categoryIcon(): string
    {
        return $this->category?->icon ?: self::DEFAULT_CATEGORY['icon'];
    }

    public function categoryGradient(): string
    {
        return $this->category?->gradient ?: self::DEFAULT_CATEGORY['gradient'];
    }

    /**
     * Danh sách chuẩn đầu ra của học phần (tách theo từng dòng).
     *
     * @return list<string>
     */
    public function outcomesList(): array
    {
        if (! $this->outcomes) {
            return [];
        }

        return array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', $this->outcomes) ?: [])
        ));
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'dang_ky_hoc', 'classroom_id', 'student_id')
            ->withPivot('status')
            ->wherePivot('status', 'approved')
            ->withTimestamps();
    }

    public function pendingStudents(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'dang_ky_hoc', 'classroom_id', 'student_id')
            ->withPivot('status')
            ->wherePivot('status', 'pending')
            ->withTimestamps();
    }

    public function isPublic(): bool
    {
        return ($this->visibility ?? self::VISIBILITY_PUBLIC) === self::VISIBILITY_PUBLIC;
    }

    public function isPrivate(): bool
    {
        return ! $this->isPublic();
    }

    public function hasEnrollmentPassword(): bool
    {
        return ! empty($this->enrollment_password);
    }

    public static function generateUniqueCode(): string
    {
        do {
            $code = strtoupper(Str::random(6));
        } while (self::where('code', $code)->exists());

        return $code;
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy('id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'classroom_id')->orderBy('id');
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class)->orderBy('id');
    }

    public function isManagedBy(User $user): bool
    {
        return $user->isTeacher() && $this->teacher_id === $user->id;
    }

    public function isAccessibleBy(User $user): bool
    {
        if ($this->isManagedBy($user)) {
            return true;
        }

        return $user->isStudent()
            && $this->students()->where('nguoi_dung.id', $user->id)->exists();
    }
}
