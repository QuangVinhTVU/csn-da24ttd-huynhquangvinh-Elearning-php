<?php

namespace App\Http\Controllers;

use App\Models\Submission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        if ($user->isTeacher()) {
            $classrooms = $user->classroomsTaught()
                ->withCount(['students', 'lessons'])
                ->get();

            $stats = [
                'classes' => $classrooms->count(),
                'students' => $classrooms->sum('students_count'),
                'lessons' => $classrooms->sum('lessons_count'),
            ];
        } else {
            $classrooms = $user->classroomsJoined()
                ->withCount('lessons')
                ->get();

            $stats = [
                'classes' => $classrooms->count(),
                'lessons' => $classrooms->sum('lessons_count'),
                'quizzes' => Submission::where('student_id', $user->id)->count(),
            ];
        }

        return view('profile.edit', compact('user', 'stats'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('nguoi_dung', 'email')->ignore($user->id),
            ],
            'phone' => ['nullable', 'string', 'max:20'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', Rule::in(['Nam', 'Nữ', 'Khác'])],
            'faculty' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Vui lòng nhập họ và tên.',
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email không hợp lệ.',
            'email.unique' => 'Email này đã được sử dụng.',
            'phone.max' => 'Số điện thoại không được vượt quá 20 ký tự.',
            'date_of_birth.date' => 'Ngày sinh không hợp lệ.',
            'gender.in' => 'Giới tính không hợp lệ.',
            'faculty.max' => 'Tên khoa không được vượt quá 255 ký tự.',
        ]);

        if (! $user->isAdmin()) {
            unset($data['faculty']);
        }

        $user->update($data);

        return redirect()->route('profile.edit')
            ->with('status', 'Đã cập nhật thông tin cá nhân.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'current_password.current_password' => 'Mật khẩu hiện tại không đúng.',
            'password.required' => 'Vui lòng nhập mật khẩu mới.',
            'password.min' => 'Mật khẩu mới phải có ít nhất 8 ký tự.',
            'password.confirmed' => 'Mật khẩu nhập lại không khớp.',
        ]);

        $request->user()->update(['password' => $data['password']]);

        return redirect()->to(route('profile.edit').'#tab-security')
            ->with('status', 'Đã đổi mật khẩu thành công.');
    }

    public function markNotificationsRead(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $targetTime = $request->filled('read_until')
            ? Carbon::createFromTimestamp((int) $request->input('read_until'))
            : now();

        if (! $user->notifications_read_at || $targetTime->greaterThan($user->notifications_read_at)) {
            $user->update(['notifications_read_at' => $targetTime]);
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back();
    }
}
