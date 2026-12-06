<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Classroom;
use App\Models\Document;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClassroomController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $data['visibility'] = $data['visibility'] ?? Classroom::VISIBILITY_PUBLIC;

        if (! empty($data['enrollment_password'])) {
            $data['enrollment_password'] = Hash::make($data['enrollment_password']);
        } else {
            unset($data['enrollment_password']);
        }

        $data['code'] = Classroom::generateUniqueCode();
        $data['teacher_id'] = $request->user()->id;

        $classroom = Classroom::create($data);

        return redirect()->route('classrooms.show', $classroom)
            ->with('status', 'Đã tạo khóa học. Mã tham gia: '.$classroom->code);
    }

    public function update(Request $request, Classroom $classroom): RedirectResponse
    {
        abort_unless($classroom->isManagedBy($request->user()), 403);

        $data = $this->validatedData($request);
        $data['visibility'] = $data['visibility'] ?? $classroom->visibility ?? Classroom::VISIBILITY_PUBLIC;

        if ($request->boolean('clear_enrollment_password')) {
            $data['enrollment_password'] = null;
        } elseif (! empty($data['enrollment_password'])) {
            $data['enrollment_password'] = Hash::make($data['enrollment_password']);
        } else {
            unset($data['enrollment_password']);
        }

        $classroom->update($data);

        return redirect()->route('classrooms.show', $classroom)
            ->with('status', 'Đã cập nhật thông tin khóa học.');
    }

    /**
     * @return array{name: string, description: ?string, outcomes: ?string, category_id: ?int, visibility: ?string, enrollment_password?: ?string}
     */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'outcomes' => ['nullable', 'string', 'max:2000'],
            'category_id' => ['nullable', 'integer', 'exists:danh_muc,id'],
            'visibility' => ['nullable', Rule::in([Classroom::VISIBILITY_PUBLIC, Classroom::VISIBILITY_PRIVATE])],
            'enrollment_password' => ['nullable', 'string', 'max:100'],
        ], [
            'name.required' => 'Vui lòng nhập tên khóa học.',
            'category_id.exists' => 'Danh mục khóa học không hợp lệ.',
            'visibility.in' => 'Chế độ khóa học không hợp lệ.',
        ]);
    }

    public function show(Request $request, Classroom $classroom): View
    {
        abort_unless($classroom->isAccessibleBy($request->user()), 403);

        $classroom->load([
            'teacher',
            'category',
            'students',
            'documents' => fn ($query) => $query->select(Document::METADATA_COLUMNS),
            'lessons' => fn ($query) => $query->select(Lesson::METADATA_COLUMNS)
                ->with(['documents' => fn ($docQuery) => $docQuery->select(Document::METADATA_COLUMNS)]),
            'quizzes.questions',
        ]);

        if ($classroom->isManagedBy($request->user())) {
            $classroom->load([
                'pendingStudents',
                'lessons.completedStudents',
                'quizzes.submissions.student',
            ]);

            $totalItems = $classroom->lessons->count() + $classroom->quizzes->count();

            $classroom->students->each(function (User $student) use ($classroom, $totalItems) {
                $completedLessons = $classroom->lessons
                    ->filter(fn ($lesson) => $lesson->completedStudents->contains('id', $student->id))
                    ->count();

                $completedQuizzes = $classroom->quizzes
                    ->filter(fn ($quiz) => $quiz->submissions->contains('student_id', $student->id))
                    ->count();

                $student->setAttribute('completed_lessons_count', $completedLessons);
                $student->setAttribute('completed_quizzes_count', $completedQuizzes);
                $student->setAttribute(
                    'progress_percent',
                    $totalItems > 0 ? (int) round(($completedLessons + $completedQuizzes) / $totalItems * 100) : 0
                );
            });
        } else {
            $classroom->load([
                'lessons.completedStudents' => fn ($query) => $query->where('nguoi_dung.id', $request->user()->id),
                'quizzes.submissions' => fn ($query) => $query->where('student_id', $request->user()->id),
            ]);
        }

        $categories = Category::orderBy('name')->get();

        return view('classrooms.show', compact('classroom', 'categories'));
    }

    public function join(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:10'],
        ], [
            'code.required' => 'Vui lòng nhập mã khóa học.',
        ]);

        $classroom = Classroom::where('code', strtoupper(trim($data['code'])))->first();

        if (! $classroom) {
            return back()->withErrors(['code' => 'Mã khóa học không tồn tại.'])->withInput();
        }

        return $this->processEnrollment($request, $classroom, true);
    }

    public function enroll(Request $request, Classroom $classroom): RedirectResponse
    {
        return $this->processEnrollment($request, $classroom);
    }

    private function processEnrollment(Request $request, Classroom $classroom, bool $fromJoinForm = false): RedirectResponse
    {
        $studentId = $request->user()->id;
        $statusKey = $fromJoinForm ? 'join_status' : 'status';

        if ($classroom->students()->where('nguoi_dung.id', $studentId)->exists()) {
            return redirect()->route('classrooms.show', $classroom)
                ->with('status', 'Bạn đã ghi danh khóa học này rồi.');
        }

        if ($classroom->isPublic()) {
            return $this->approveEnrollment($classroom, $studentId);
        }

        $password = (string) $request->input('enrollment_password', '');

        if ($password !== '') {
            if (! $classroom->hasEnrollmentPassword() || ! Hash::check($password, $classroom->enrollment_password)) {
                return back()->withErrors(['enrollment_password' => 'Mật khẩu ghi danh không đúng.'])->withInput();
            }

            return $this->approveEnrollment($classroom, $studentId);
        }

        $classroom->pendingStudents()->syncWithoutDetaching([
            $studentId => ['status' => 'pending'],
        ]);

        return back()->with($statusKey, 'Khóa học riêng tư: đã gửi yêu cầu ghi danh, vui lòng chờ giảng viên duyệt.');
    }

    public function approveStudent(Request $request, Classroom $classroom, User $student): RedirectResponse
    {
        abort_unless($classroom->isManagedBy($request->user()), 403);

        $classroom->pendingStudents()->updateExistingPivot($student->id, ['status' => 'approved']);

        return back()->with('status', 'Đã duyệt học viên '.$student->name.' vào khóa học.');
    }

    public function rejectStudent(Request $request, Classroom $classroom, User $student): RedirectResponse
    {
        abort_unless($classroom->isManagedBy($request->user()), 403);

        $classroom->pendingStudents()->detach($student->id);

        return back()->with('status', 'Đã từ chối yêu cầu ghi danh của '.$student->name.'.');
    }

    public function removeStudent(Request $request, Classroom $classroom, User $student): RedirectResponse
    {
        abort_unless($classroom->isManagedBy($request->user()), 403);

        $classroom->students()->detach($student->id);

        return back()->with('status', 'Đã xoá học viên '.$student->name.' khỏi khóa học.');
    }

    private function approveEnrollment(Classroom $classroom, int $studentId): RedirectResponse
    {
        if ($classroom->students()->where('nguoi_dung.id', $studentId)->exists()) {
            return redirect()->route('classrooms.show', $classroom)
                ->with('status', 'Bạn đã ghi danh khóa học này rồi.');
        }

        if ($classroom->pendingStudents()->where('nguoi_dung.id', $studentId)->exists()) {
            $classroom->pendingStudents()->updateExistingPivot($studentId, ['status' => 'approved']);
        } else {
            $classroom->students()->attach($studentId, ['status' => 'approved']);
        }

        return redirect()->route('classrooms.show', $classroom)
            ->with('status', 'Ghi danh khóa học thành công.');
    }

    public function destroy(Request $request, Classroom $classroom): RedirectResponse
    {
        abort_unless($classroom->isManagedBy($request->user()), 403);

        $classroom->delete();

        return redirect()->route('dashboard')->with('status', 'Đã xoá khóa học.');
    }
}
