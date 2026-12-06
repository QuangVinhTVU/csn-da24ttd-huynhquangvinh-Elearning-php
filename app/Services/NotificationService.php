<?php

namespace App\Services;

use App\Models\Classroom;
use App\Models\Document;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class NotificationService
{
    private const LIMIT = 8;

    /**
     * Tổng hợp thông báo mới nhất theo vai trò người dùng.
     *
     * @return Collection<int, array{icon: string, text: string, time: string, timestamp: int, url: ?string, is_unread: bool}>
     */
    public function forUser(User $user): Collection
    {
        $items = match ($user->role) {
            User::ROLE_ADMIN => $this->forAdmin(),
            User::ROLE_TEACHER => $this->forTeacher($user),
            default => $this->forStudent($user),
        };

        $readAtTimestamp = $user->notifications_read_at?->timestamp;

        return $items
            ->sortByDesc('timestamp')
            ->take(self::LIMIT)
            ->map(fn (array $item) => [
                'icon' => $item['icon'],
                'text' => $item['text'],
                'time' => $item['time'],
                'timestamp' => (int) $item['timestamp'],
                'url' => $item['url'],
                'is_unread' => $readAtTimestamp === null || $item['timestamp'] > $readAtTimestamp,
            ])
            ->values();
    }

    private function forTeacher(User $teacher): Collection
    {
        $enrollments = DB::table('dang_ky_hoc')
            ->join('khoa_hoc', 'khoa_hoc.id', '=', 'dang_ky_hoc.classroom_id')
            ->join('nguoi_dung', 'nguoi_dung.id', '=', 'dang_ky_hoc.student_id')
            ->where('khoa_hoc.teacher_id', $teacher->id)
            ->orderByDesc('dang_ky_hoc.updated_at')
            ->limit(self::LIMIT)
            ->get([
                'khoa_hoc.id as classroom_id',
                'khoa_hoc.name as classroom_name',
                'nguoi_dung.name as student_name',
                'dang_ky_hoc.status',
                'dang_ky_hoc.updated_at',
            ])
            ->map(function ($row) {
                $at = Carbon::parse($row->updated_at);
                $isPending = $row->status === 'pending';

                return [
                    'icon' => $isPending
                        ? 'fa-solid fa-user-clock text-warning'
                        : 'fa-solid fa-user-check text-primary',
                    'text' => $isPending
                        ? $row->student_name.' xin duyệt vào khóa học "'.$row->classroom_name.'"'
                        : $row->student_name.' đã tham gia khóa học "'.$row->classroom_name.'"',
                    'time' => $at->format('d/m/Y H:i'),
                    'timestamp' => $at->timestamp,
                    'url' => route('classrooms.show', $row->classroom_id),
                ];
            });

        $submissions = Submission::query()
            ->whereHas('quiz.classroom', fn ($query) => $query->where('teacher_id', $teacher->id))
            ->with(['student', 'quiz'])
            ->latest()
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (Submission $submission) => [
                'icon' => 'fa-solid fa-circle-check text-success',
                'text' => $submission->student->name.' đã nộp "'.$submission->quiz->title.'" ('.$submission->formattedScore().'%)',
                'time' => $submission->created_at->format('d/m/Y H:i'),
                'timestamp' => $submission->created_at->timestamp,
                'url' => route('quizzes.show', $submission->quiz),
            ]);

        return $enrollments->concat($submissions);
    }

    private function forStudent(User $student): Collection
    {
        $enrollments = DB::table('dang_ky_hoc')
            ->join('khoa_hoc', 'khoa_hoc.id', '=', 'dang_ky_hoc.classroom_id')
            ->where('dang_ky_hoc.student_id', $student->id)
            ->orderByDesc('dang_ky_hoc.updated_at')
            ->limit(5)
            ->get([
                'khoa_hoc.id as classroom_id',
                'khoa_hoc.name as classroom_name',
                'dang_ky_hoc.status',
                'dang_ky_hoc.updated_at',
            ])
            ->map(function ($row) {
                $at = Carbon::parse($row->updated_at);
                $isPending = $row->status === 'pending';

                return [
                    'icon' => $isPending
                        ? 'fa-solid fa-clock text-warning'
                        : 'fa-solid fa-circle-check text-success',
                    'text' => $isPending
                        ? 'Yêu cầu ghi danh "'.$row->classroom_name.'" đang chờ giảng viên duyệt'
                        : 'Bạn đã được ghi danh vào khóa học "'.$row->classroom_name.'"',
                    'time' => $at->format('d/m/Y H:i'),
                    'timestamp' => $at->timestamp,
                    'url' => $isPending ? route('courses.library') : route('classrooms.show', $row->classroom_id),
                ];
            });

        $submissions = Submission::query()
            ->where('student_id', $student->id)
            ->with('quiz')
            ->latest()
            ->limit(4)
            ->get()
            ->map(fn (Submission $submission) => [
                'icon' => 'fa-solid fa-award text-success',
                'text' => 'Kết quả "'.$submission->quiz->title.'": '.$submission->formattedScore().'%',
                'time' => $submission->created_at->format('d/m/Y H:i'),
                'timestamp' => $submission->created_at->timestamp,
                'url' => route('quizzes.result', $submission->quiz),
            ]);

        $openQuizzes = Quiz::query()
            ->where('is_open', true)
            ->whereHas('classroom.students', fn ($query) => $query->where('nguoi_dung.id', $student->id))
            ->whereDoesntHave('submissions', fn ($query) => $query->where('student_id', $student->id))
            ->with('classroom')
            ->latest()
            ->limit(4)
            ->get()
            ->map(fn (Quiz $quiz) => [
                'icon' => 'fa-solid fa-list-check text-primary',
                'text' => 'Khóa học "'.$quiz->classroom->name.'" có bài kiểm tra: '.$quiz->title,
                'time' => $quiz->created_at->format('d/m/Y H:i'),
                'timestamp' => $quiz->created_at->timestamp,
                'url' => route('quizzes.show', $quiz),
            ]);

        $lessons = Lesson::query()
            ->select(['id', 'classroom_id', 'title', 'created_at'])
            ->whereHas('classroom.students', fn ($query) => $query->where('nguoi_dung.id', $student->id))
            ->with('classroom')
            ->latest()
            ->limit(4)
            ->get()
            ->map(fn (Lesson $lesson) => [
                'icon' => 'fa-solid fa-circle-play text-primary',
                'text' => 'Khóa học "'.$lesson->classroom->name.'" có bài giảng mới: '.$lesson->title,
                'time' => $lesson->created_at->format('d/m/Y H:i'),
                'timestamp' => $lesson->created_at->timestamp,
                'url' => route('lessons.show', $lesson),
            ]);

        $documents = Document::query()
            ->select(['id', 'classroom_id', 'lesson_id', 'title', 'created_at'])
            ->where(function ($query) use ($student) {
                $query->whereHas('classroom.students', fn ($sub) => $sub->where('nguoi_dung.id', $student->id))
                    ->orWhereHas('lesson.classroom.students', fn ($sub) => $sub->where('nguoi_dung.id', $student->id));
            })
            ->with(['classroom', 'lesson.classroom'])
            ->latest()
            ->limit(4)
            ->get()
            ->map(function (Document $document) {
                $classroom = $document->ownerClassroom();

                return [
                    'icon' => 'fa-solid fa-file-arrow-up text-warning',
                    'text' => 'Khóa học "'.$classroom->name.'" có tài liệu mới: '.$document->title,
                    'time' => $document->created_at->format('d/m/Y H:i'),
                    'timestamp' => $document->created_at->timestamp,
                    'url' => route('classrooms.show', $classroom),
                ];
            });

        return $enrollments
            ->concat($submissions)
            ->concat($openQuizzes)
            ->concat($lessons)
            ->concat($documents);
    }

    private function forAdmin(): Collection
    {
        $users = User::query()
            ->latest()
            ->limit(4)
            ->get()
            ->map(fn (User $user) => [
                'icon' => 'fa-solid fa-user-plus text-primary',
                'text' => 'Tài khoản '.$user->roleLabel().': '.$user->name,
                'time' => $user->created_at->format('d/m/Y H:i'),
                'timestamp' => $user->created_at->timestamp,
                'url' => route('admin.users.index'),
            ]);

        $courses = Classroom::query()
            ->with('teacher')
            ->latest()
            ->limit(4)
            ->get()
            ->map(fn (Classroom $course) => [
                'icon' => 'fa-solid fa-book-open text-success',
                'text' => 'Khóa học "'.$course->name.'" (GV: '.$course->teacher->name.')',
                'time' => $course->created_at->format('d/m/Y H:i'),
                'timestamp' => $course->created_at->timestamp,
                'url' => route('admin.courses.index'),
            ]);

        return $users->concat($courses);
    }
}
