<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'phone', 'date_of_birth', 'gender', 'faculty', 'notifications_read_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $table = 'nguoi_dung';

    public const ROLE_ADMIN = 'admin';

    public const ROLE_TEACHER = 'teacher';

    public const ROLE_STUDENT = 'student';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'date_of_birth' => 'date',
            'notifications_read_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function avatarUrl(int $size = 80): string
    {
        return 'https://ui-avatars.com/api/?name='.urlencode($this->name).'&background=0d6efd&color=fff&size='.$size;
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'Quản trị viên',
            self::ROLE_TEACHER => 'Giảng viên',
            default => 'Học viên',
        };
    }

    public function userCode(): string
    {
        $prefix = match ($this->role) {
            self::ROLE_ADMIN => 'AD',
            self::ROLE_TEACHER => 'GV',
            default => 'SV',
        };

        $number = $this->isAdmin()
            ? max(1, self::where('role', self::ROLE_ADMIN)->where('id', '<=', $this->id)->count())
            : $this->id;

        return $prefix.str_pad((string) $number, 3, '0', STR_PAD_LEFT);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isTeacher(): bool
    {
        return $this->role === self::ROLE_TEACHER;
    }

    public function isStudent(): bool
    {
        return $this->role === self::ROLE_STUDENT;
    }

    /**
     * Các lớp học mà giảng viên này phụ trách.
     */
    public function classroomsTaught(): HasMany
    {
        return $this->hasMany(Classroom::class, 'teacher_id');
    }

    /**
     * Các lớp học mà học viên này đã tham gia.
     */
    public function classroomsJoined(): BelongsToMany
    {
        return $this->belongsToMany(Classroom::class, 'dang_ky_hoc', 'student_id', 'classroom_id')
            ->withPivot('status')
            ->wherePivot('status', 'approved')
            ->withTimestamps();
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class, 'student_id');
    }

    public function completedLessons(): BelongsToMany
    {
        return $this->belongsToMany(Lesson::class, 'tien_do_bai_giang', 'student_id', 'lesson_id')
            ->withTimestamps();
    }
}
