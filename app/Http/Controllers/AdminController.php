<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        $stats = [
            'teachers' => User::where('role', User::ROLE_TEACHER)->count(),
            'students' => User::where('role', User::ROLE_STUDENT)->count(),
            'courses' => Classroom::count(),
            'categories' => Category::count(),
        ];

        $recentUsers = User::latest()->limit(5)->get();
        $recentCourses = Classroom::with(['teacher', 'category'])
            ->withCount('students')
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentUsers', 'recentCourses'));
    }

    public function users(Request $request): View
    {
        $role = (string) $request->query('role', 'all');
        $search = trim((string) $request->query('q', ''));

        $query = User::query()->withCount(['classroomsTaught', 'classroomsJoined']);

        if (in_array($role, [User::ROLE_ADMIN, User::ROLE_TEACHER, User::ROLE_STUDENT], true)) {
            $query->where('role', $role);
        }

        if ($search !== '') {
            $query->where(function (Builder $subQuery) use ($search) {
                $subQuery->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('faculty', 'like', '%'.$search.'%');
            });
        }

        $users = $query
            ->orderByRaw("CASE role WHEN 'admin' THEN 1 WHEN 'teacher' THEN 2 ELSE 3 END")
            ->orderBy('id')
            ->get();

        return view('admin.users', compact('users', 'role', 'search'));
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:nguoi_dung,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in([User::ROLE_TEACHER, User::ROLE_STUDENT])],
            'faculty' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
        ], [
            'name.required' => 'Vui lòng nhập họ tên.',
            'email.required' => 'Vui lòng nhập email.',
            'email.unique' => 'Email này đã được sử dụng.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.min' => 'Mật khẩu phải có ít nhất 8 ký tự.',
            'role.in' => 'Vai trò chỉ có thể là Giảng viên hoặc Học viên.',
        ]);

        User::create($data);

        return redirect()->route('admin.users.index')
            ->with('status', 'Đã tạo tài khoản '.$data['name'].' thành công.');
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('nguoi_dung', 'email')->ignore($user->id),
            ],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_TEACHER, User::ROLE_STUDENT])],
            'faculty' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['nullable', 'string', 'min:8'],
        ], [
            'name.required' => 'Vui lòng nhập họ tên.',
            'email.unique' => 'Email này đã được sử dụng.',
            'password.min' => 'Mật khẩu mới phải có ít nhất 8 ký tự.',
        ]);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        if ($user->id === $request->user()->id && $data['role'] !== User::ROLE_ADMIN) {
            return back()->withErrors(['role' => 'Không thể tự hạ quyền tài khoản Quản trị viên đang đăng nhập.']);
        }

        $user->update($data);

        return redirect()->route('admin.users.index')
            ->with('status', 'Đã cập nhật tài khoản '.$user->name.'.');
    }

    public function destroyUser(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Không thể tự xoá tài khoản đang đăng nhập.']);
        }

        $name = $user->name;
        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('status', 'Đã xoá tài khoản '.$name.'.');
    }

    public function courses(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $query = Classroom::query()
            ->with(['teacher', 'category', 'students'])
            ->withCount(['lessons', 'quizzes', 'students']);

        if ($search !== '') {
            $query->where(function (Builder $subQuery) use ($search) {
                $subQuery->where('name', 'like', '%'.$search.'%')
                    ->orWhere('code', 'like', '%'.$search.'%');
            });
        }

        $courses = $query->latest()->get();
        $teachers = User::where('role', User::ROLE_TEACHER)->orderBy('name')->get();
        $students = User::where('role', User::ROLE_STUDENT)->orderBy('name')->get();
        $categories = Category::orderBy('name')->get();

        return view('admin.courses', compact('courses', 'teachers', 'students', 'categories', 'search'));
    }

    public function storeCourse(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'teacher_id' => [
                'required',
                'integer',
                Rule::exists('nguoi_dung', 'id')->where('role', User::ROLE_TEACHER),
            ],
            'category_id' => ['nullable', 'integer', 'exists:danh_muc,id'],
            'visibility' => ['nullable', Rule::in([Classroom::VISIBILITY_PUBLIC, Classroom::VISIBILITY_PRIVATE])],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [
            'name.required' => 'Vui lòng nhập tên khóa học.',
            'teacher_id.required' => 'Vui lòng chọn giảng viên phụ trách.',
            'teacher_id.exists' => 'Giảng viên được chọn không hợp lệ.',
        ]);

        $data['visibility'] = $data['visibility'] ?? Classroom::VISIBILITY_PUBLIC;
        $data['code'] = Classroom::generateUniqueCode();

        $course = Classroom::create($data);

        return redirect()->route('admin.courses.index')
            ->with('status', 'Đã tạo khóa học '.$course->name.' (Mã: '.$course->code.').');
    }

    public function assignTeacher(Request $request, Classroom $classroom): RedirectResponse
    {
        $data = $request->validate([
            'teacher_id' => [
                'required',
                'integer',
                Rule::exists('nguoi_dung', 'id')->where('role', User::ROLE_TEACHER),
            ],
        ], [
            'teacher_id.exists' => 'Giảng viên được chọn không hợp lệ.',
        ]);

        $classroom->update(['teacher_id' => $data['teacher_id']]);

        return back()->with('status', 'Đã gán giảng viên mới cho khóa học '.$classroom->name.'.');
    }

    public function assignStudent(Request $request, Classroom $classroom): RedirectResponse
    {
        $data = $request->validate([
            'student_id' => [
                'required',
                'integer',
                Rule::exists('nguoi_dung', 'id')->where('role', User::ROLE_STUDENT),
            ],
        ], [
            'student_id.exists' => 'Học viên được chọn không hợp lệ.',
        ]);

        if ($classroom->pendingStudents()->where('nguoi_dung.id', $data['student_id'])->exists()) {
            $classroom->pendingStudents()->updateExistingPivot($data['student_id'], ['status' => 'approved']);
        } else {
            $classroom->students()->syncWithoutDetaching([
                $data['student_id'] => ['status' => 'approved'],
            ]);
        }

        return back()->with('status', 'Đã gán học viên vào khóa học '.$classroom->name.'.');
    }

    public function removeStudentFromCourse(Classroom $classroom, User $student): RedirectResponse
    {
        $classroom->students()->detach($student->id);

        return back()->with('status', 'Đã gỡ học viên '.$student->name.' khỏi khóa học '.$classroom->name.'.');
    }

    public function destroyCourse(Classroom $classroom): RedirectResponse
    {
        $name = $classroom->name;
        $classroom->delete();

        return redirect()->route('admin.courses.index')
            ->with('status', 'Đã xoá khóa học '.$name.'.');
    }
}
