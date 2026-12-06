@extends('layouts.app')

@section('title', 'Quản lý khóa học & Phân công')

@section('hero')
    <section class="courses-hero-banner">
        <div class="container">
            <div class="courses-hero-content">
                <h1><i class="fa-solid fa-book-open"></i> Quản Lý Khóa Học &amp; Phân Công</h1>
                <p>Tạo khóa học mới, gán giảng viên phụ trách và gán học viên vào khóa học.</p>
            </div>
        </div>
    </section>
@endsection

@section('content')
    <div class="action-panel">
        <h3><i class="fa-solid fa-plus text-primary"></i> Tạo khóa học mới</h3>
        <form method="POST" action="{{ route('admin.courses.store') }}" class="action-form">
            @csrf
            <div class="form-group">
                <label for="admin-course-name">Tên khóa học</label>
                <input type="text" id="admin-course-name" name="name" value="{{ old('name') }}" required>
            </div>
            <div class="form-group">
                <label for="admin-course-teacher">Giảng viên phụ trách</label>
                <select id="admin-course-teacher" name="teacher_id" required>
                    <option value="">-- Chọn giảng viên --</option>
                    @foreach ($teachers as $teacher)
                        <option value="{{ $teacher->id }}" @selected((string) old('teacher_id') === (string) $teacher->id)>
                            {{ $teacher->name }} ({{ $teacher->email }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="admin-course-category">Danh mục</label>
                <select id="admin-course-category" name="category_id">
                    <option value="">-- Chưa phân loại --</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected((string) old('category_id') === (string) $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="admin-course-visibility">Chế độ</label>
                <select id="admin-course-visibility" name="visibility">
                    <option value="public">Công khai</option>
                    <option value="private">Riêng tư</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i> Tạo khóa học
            </button>
        </form>
    </div>

    <div class="content-block">
        <div class="section-title-row">
            <h3 class="content-block-title"><i class="fa-solid fa-layer-group text-primary"></i> Danh sách khóa học</h3>
            <span class="muted">{{ $courses->count() }} khóa học</span>
        </div>

        @if ($courses->isEmpty())
            <p class="muted mb-0">Chưa có khóa học nào.</p>
        @else
            @foreach ($courses as $course)
                <div class="question-block" style="margin-bottom: 18px;">
                    <div class="section-title-row" style="flex-wrap: wrap; gap: 10px;">
                        <div>
                            <h4 style="margin-bottom: 4px;">
                                {{ $course->name }}
                                <span class="course-code">{{ $course->code }}</span>
                                <span class="status-badge {{ $course->isPublic() ? 'status-done' : 'status-warn' }}">
                                    {{ $course->isPublic() ? 'Công khai' : 'Riêng tư' }}
                                </span>
                            </h4>
                            <div class="muted" style="font-size: 13px;">
                                Danh mục: {{ $course->categoryLabel() }} &middot;
                                Giảng viên: <strong>{{ $course->teacher->name }}</strong> &middot;
                                {{ $course->students_count }} học viên
                            </div>
                        </div>

                        <form method="POST" action="{{ route('admin.courses.destroy', $course) }}"
                              onsubmit="return confirm('Xoá khóa học {{ $course->name }}?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-delete-item">
                                <i class="fa-solid fa-trash-can"></i> Xoá khóa học
                            </button>
                        </form>
                    </div>

                    <div class="teacher-form-grid mt-2">
                        <form method="POST" action="{{ route('admin.courses.teacher', $course) }}"
                              style="display: flex; gap: 8px; align-items: end; flex-wrap: wrap;">
                            @csrf
                            @method('PATCH')
                            <div class="teacher-form-field" style="flex: 1;">
                                <label>Gán / Đổi giảng viên phụ trách</label>
                                <select name="teacher_id" required>
                                    @foreach ($teachers as $teacher)
                                        <option value="{{ $teacher->id }}" @selected($course->teacher_id === $teacher->id)>
                                            {{ $teacher->name }} ({{ $teacher->email }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="btn btn-outline btn-sm">
                                <i class="fa-solid fa-chalkboard-user"></i> Gán GV
                            </button>
                        </form>

                        <form method="POST" action="{{ route('admin.courses.students.assign', $course) }}"
                              style="display: flex; gap: 8px; align-items: end; flex-wrap: wrap;">
                            @csrf
                            <div class="teacher-form-field" style="flex: 1;">
                                <label>Gán học viên vào khóa học</label>
                                <select name="student_id" required>
                                    <option value="">-- Chọn học viên --</option>
                                    @foreach ($students as $student)
                                        <option value="{{ $student->id }}">{{ $student->name }} ({{ $student->email }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="fa-solid fa-user-plus"></i> Gán SV
                            </button>
                        </form>
                    </div>

                    @if ($course->students->isNotEmpty())
                        <div class="mt-2" style="display: flex; gap: 8px; flex-wrap: wrap;">
                            @foreach ($course->students as $enrolledStudent)
                                <form method="POST" action="{{ route('admin.courses.students.remove', [$course, $enrolledStudent]) }}"
                                      style="display: inline-flex; align-items: center; gap: 6px; background: #f1f5f9; padding: 4px 10px; border-radius: 20px; font-size: 13px;">
                                    @csrf
                                    @method('DELETE')
                                    <span>{{ $enrolledStudent->name }}</span>
                                    <button type="submit" title="Gỡ học viên" style="border: none; background: transparent; color: #dc2626; cursor: pointer;">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </form>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        @endif
    </div>
@endsection
