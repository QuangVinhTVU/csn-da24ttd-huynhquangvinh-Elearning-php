@extends('layouts.app')

@section('title', $classroom->name)

@php($isTeacher = $classroom->isManagedBy(auth()->user()))
@php($totalLessons = $classroom->lessons->count())
@php($completedLessons = $isTeacher ? 0 : $classroom->lessons->filter(fn ($lesson) => $lesson->completedStudents->isNotEmpty())->count())
@php($totalQuizzes = $classroom->quizzes->count())
@php($completedQuizzes = $isTeacher ? 0 : $classroom->quizzes->filter(fn ($quiz) => $quiz->submissions->isNotEmpty())->count())
@php($totalItems = $totalLessons + $totalQuizzes)
@php($completedItems = $completedLessons + $completedQuizzes)
@php($studentProgress = $totalItems > 0 ? (int) round($completedItems / $totalItems * 100) : 0)

@section('hero')
    <section class="course-detail-header">
        <div class="container">
            <div class="breadcrumb-nav" style="padding-top: 0; color: #94a3b8;">
                <div class="breadcrumb-list">
                    <a href="{{ route('dashboard') }}">Trang chủ</a>
                    <i class="fa-solid fa-chevron-right breadcrumb-separator"></i>
                    <a href="{{ route('courses.index') }}">Khóa học của tôi</a>
                    <i class="fa-solid fa-chevron-right breadcrumb-separator"></i>
                    <span>{{ $classroom->name }}</span>
                </div>
            </div>

            <div class="course-detail-header-content">
                <span class="course-badge-main">{{ $classroom->categoryLabel() }}</span>
                <h1 class="course-detail-title">{{ $classroom->name }}</h1>
                <p class="course-detail-desc">{{ $classroom->description ?: 'Khóa học chưa có mô tả chi tiết.' }}</p>

                <div class="course-meta-row">
                    <div class="course-meta-item">
                        <i class="fa-solid fa-user-tie"></i>
                        <span>Giảng viên: <strong>{{ $classroom->teacher->name }}</strong></span>
                    </div>
                    <div class="course-meta-item">
                        <i class="fa-solid fa-users"></i>
                        <span>{{ $classroom->students->count() }} học viên</span>
                    </div>
                    <div class="course-meta-item">
                        <i class="fa-solid fa-book"></i>
                        <span>{{ $classroom->lessons->count() }} bài học</span>
                    </div>
                    <div class="course-meta-item">
                        <i class="fa-solid fa-list-check"></i>
                        <span>{{ $classroom->quizzes->count() }} bài kiểm tra</span>
                    </div>
                    <div class="course-meta-item">
                        <i class="fa-solid fa-key"></i>
                        <span>Mã khóa học: <strong>{{ $classroom->code }}</strong></span>
                    </div>
                    @if ($isTeacher)
                        <div class="course-meta-item">
                            <i class="fa-solid {{ $classroom->isPublic() ? 'fa-earth-asia' : 'fa-lock' }}"></i>
                            <span>{{ $classroom->isPublic() ? 'Công khai' : 'Riêng tư' }}</span>
                        </div>
                    @endif
                </div>

                @if ($isTeacher)
                    <form method="POST" action="{{ route('classrooms.destroy', $classroom) }}" class="mt-2"
                          onsubmit="return confirm('Xoá khóa học này cùng toàn bộ bài học và bài kiểm tra?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm">
                            <i class="fa-solid fa-trash-can"></i> Xoá khóa học
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </section>
@endsection

@section('content')
    <div class="course-detail-layout">
        <div class="course-main-content">

            @unless ($isTeacher)
                <div class="content-block">
                    <div class="section-title-row">
                        <h3 class="content-block-title">
                            <i class="fa-solid fa-chart-pie text-primary"></i> Tiến độ học tập
                        </h3>
                        <span class="muted">{{ $completedItems }}/{{ $totalItems }} mục</span>
                    </div>
                    <div class="progress-bar-wrapper">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: {{ $studentProgress }}%;"></div>
                        </div>
                        <span class="progress-percent">{{ $studentProgress }}%</span>
                    </div>
                    <p class="form-text">
                        {{ $totalItems > 0
                            ? 'Bạn đã hoàn thành '.$completedLessons.'/'.$totalLessons.' bài giảng và '.$completedQuizzes.'/'.$totalQuizzes.' bài kiểm tra của khóa học.'
                            : 'Khóa học chưa có bài giảng hoặc bài kiểm tra nào.' }}
                    </p>
                </div>
            @endunless

            <div class="content-block">
                <h3 class="content-block-title">
                    <i class="fa-solid fa-circle-info text-primary"></i> Mô tả học phần
                </h3>
                <p class="lms-desc-text">{{ $classroom->description ?: 'Giảng viên chưa cập nhật mô tả cho khóa học này.' }}</p>

                @if ($isTeacher)
                    <details class="mt-2">
                        <summary class="btn btn-outline btn-sm" style="cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                            <i class="fa-solid fa-pen-to-square"></i> Chỉnh sửa thông tin khóa học
                        </summary>
                        <form method="POST" action="{{ route('classrooms.update', $classroom) }}" class="teacher-inline-form mt-2">
                            @csrf
                            @method('PUT')
                            <div class="teacher-form-grid">
                                <div class="teacher-form-field">
                                    <label for="edit-class-name">Tên khóa học</label>
                                    <input type="text" id="edit-class-name" name="name"
                                           value="{{ old('name', $classroom->name) }}" required>
                                </div>
                                <div class="teacher-form-field">
                                    <label for="edit-class-category">Danh mục</label>
                                    <select id="edit-class-category" name="category_id">
                                        <option value="">-- Chưa phân loại --</option>
                                        @foreach ($categories as $categoryItem)
                                            <option value="{{ $categoryItem->id }}"
                                                @selected((string) old('category_id', $classroom->category_id) === (string) $categoryItem->id)>
                                                {{ $categoryItem->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="teacher-form-field mt-1">
                                <label for="edit-class-description">Mô tả học phần</label>
                                <textarea id="edit-class-description" name="description" rows="3">{{ old('description', $classroom->description) }}</textarea>
                            </div>
                            <div class="teacher-form-field mt-1">
                                <label for="edit-class-outcomes">Chuẩn đầu ra (mỗi dòng 1 ý)</label>
                                <textarea id="edit-class-outcomes" name="outcomes" rows="3"
                                          placeholder="Mỗi dòng là một mục tiêu đầu ra...">{{ old('outcomes', $classroom->outcomes) }}</textarea>
                            </div>
                            <div class="teacher-form-grid mt-1">
                                <div class="teacher-form-field">
                                    <label for="edit-class-visibility">Chế độ khóa học</label>
                                    <select id="edit-class-visibility" name="visibility">
                                        <option value="public" @selected(old('visibility', $classroom->visibility ?? 'public') === 'public')>Công khai (cho phép tự ghi danh)</option>
                                        <option value="private" @selected(old('visibility', $classroom->visibility) === 'private')>Riêng tư (cần mật khẩu hoặc duyệt)</option>
                                    </select>
                                </div>
                                <div class="teacher-form-field">
                                    <label for="edit-class-password">Mật khẩu ghi danh (để trống nếu giữ nguyên)</label>
                                    <input type="text" id="edit-class-password" name="enrollment_password"
                                           placeholder="{{ $classroom->hasEnrollmentPassword() ? 'Đã có mật khẩu — nhập mới để đổi' : 'Chưa đặt mật khẩu' }}">
                                    @if ($classroom->hasEnrollmentPassword())
                                        <label style="display: inline-flex; align-items: center; gap: 6px; margin-top: 6px; font-weight: 400; font-size: 13px;">
                                            <input type="checkbox" name="clear_enrollment_password" value="1"> Xoá mật khẩu ghi danh
                                        </label>
                                    @endif
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm mt-1">
                                <i class="fa-solid fa-floppy-disk"></i> Lưu thay đổi
                            </button>
                        </form>
                    </details>
                @endif
            </div>

            @php($outcomes = $classroom->outcomesList())
            @if ($outcomes !== [])
                <div class="content-block">
                    <h3 class="content-block-title">
                        <i class="fa-solid fa-circle-check text-success"></i> Sau khi hoàn thành học phần này, sinh viên có thể:
                    </h3>
                    <ul class="lms-outcome-list">
                        @foreach ($outcomes as $outcome)
                            <li><i class="fa-solid fa-check"></i><span>{{ $outcome }}</span></li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- ================= CÁC TÀI LIỆU ================= --}}
            @php($allDocuments = $classroom->documents->merge($classroom->lessons->flatMap->documents)->unique('id'))
            <div class="content-block">
                <div class="section-title-row">
                    <h3 class="content-block-title">
                        <i class="fa-solid fa-folder-open text-warning"></i> Các tài liệu
                    </h3>
                    <span class="muted">{{ $allDocuments->count() }} tài liệu</span>
                </div>

                @if ($allDocuments->isEmpty())
                    <p class="muted mb-0">Khóa học chưa có tài liệu nào.</p>
                @else
                    <div class="curriculum-chapter">
                        <div class="chapter-header">
                            <span class="chapter-title">
                                <i class="fa-solid fa-file-pdf text-danger"></i> Tài liệu học tập
                            </span>
                            <span class="chapter-count">{{ $allDocuments->count() }} tệp</span>
                        </div>
                        <div class="lesson-list">
                            @foreach ($allDocuments as $document)
                                <div class="lesson-item">
                                    <div class="lesson-left">
                                        <div class="lesson-type-icon type-doc">
                                            <i class="fa-solid fa-file-lines"></i>
                                        </div>
                                        <div>
                                            <a class="lesson-name" href="{{ route('documents.download', $document) }}">
                                                {{ $document->title }}
                                            </a>
                                            <div class="muted" style="font-size: 12.5px;">
                                                {{ $document->original_name }}
                                            </div>
                                        </div>
                                    </div>

                                    <div class="lesson-right">
                                        <a class="btn-preview" href="{{ route('documents.download', $document) }}">
                                            <i class="fa-solid fa-download"></i> Tải xuống
                                        </a>

                                        @if ($isTeacher)
                                            <form method="POST" action="{{ route('documents.destroy', $document) }}"
                                                  onsubmit="return confirm('Xoá tài liệu này?');">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="redirect_to" value="classroom">
                                                <button type="submit" class="btn-delete-item">
                                                    <i class="fa-solid fa-trash-can"></i> Xoá
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($isTeacher)
                    @php($acceptList = '.'.implode(',.', \App\Http\Controllers\DocumentController::ALLOWED_EXTENSIONS))
                    <form method="POST" action="{{ route('classrooms.documents.store', $classroom) }}"
                          enctype="multipart/form-data" class="teacher-inline-form mt-2">
                        @csrf
                        <h4><i class="fa-solid fa-upload text-primary"></i> Tải lên tài liệu mới</h4>
                        <div class="teacher-form-grid">
                            <div class="teacher-form-field">
                                <label for="class-doc-title">Tên tài liệu (không bắt buộc)</label>
                                <input type="text" id="class-doc-title" name="title"
                                       placeholder="Để trống để lấy theo tên tệp">
                            </div>
                            <div class="teacher-form-field">
                                <label for="class-doc-files">Chọn một hoặc nhiều tệp</label>
                                <input type="file" id="class-doc-files" name="files[]" multiple
                                       accept="{{ $acceptList }}" required>
                            </div>
                        </div>
                        <p class="form-text mb-0 mt-1">
                            Hỗ trợ: PDF, Word, PowerPoint, Excel, TXT, CSV, MD, JSON, ZIP/RAR/7Z, Ảnh (JPG/PNG/WEBP), Âm thanh (MP3/WAV) — tối đa 20MB/tệp.
                        </p>
                        <button type="submit" class="btn btn-primary btn-sm mt-1">
                            <i class="fa-solid fa-upload"></i> Tải lên tài liệu
                        </button>
                    </form>
                @endif
            </div>

            {{-- ================= CÁC VIDEO BÀI GIẢNG ================= --}}
            <div class="content-block">
                <div class="section-title-row">
                    <h3 class="content-block-title">
                        <i class="fa-solid fa-circle-play text-primary"></i> Các video bài giảng
                    </h3>
                    <span class="muted">{{ $classroom->lessons->count() }} bài học</span>
                </div>

                @if ($classroom->lessons->isEmpty())
                    <p class="muted mb-0">Khóa học chưa có bài giảng nào.</p>
                @else
                    <div class="curriculum-chapter">
                        <div class="chapter-header">
                            <span class="chapter-title">
                                <i class="fa-solid fa-folder-open text-warning"></i> Nội dung học phần
                            </span>
                            <span class="chapter-count">{{ $classroom->lessons->count() }} bài</span>
                        </div>
                        <div class="lesson-list">
                            @foreach ($classroom->lessons as $lesson)
                                <div class="lesson-item">
                                    <div class="lesson-left">
                                        <div class="lesson-type-icon {{ $lesson->hasVideo() ? 'type-video' : 'type-doc' }}">
                                            <i class="fa-solid {{ $lesson->hasVideo() ? 'fa-circle-play' : 'fa-file-lines' }}"></i>
                                        </div>
                                        <div>
                                            <a class="lesson-name" href="{{ route('lessons.show', $lesson) }}">
                                                {{ $lesson->title }}
                                            </a>
                                            <div class="muted" style="font-size: 12.5px;">
                                                {{ $lesson->hasVideo() ? 'Video bài giảng' : 'Bài giảng nội dung' }}
                                            </div>
                                        </div>
                                    </div>

                                    <div class="lesson-right">
                                        @unless ($isTeacher)
                                            @if ($lesson->completedStudents->isNotEmpty())
                                                <span class="status-badge status-done">
                                                    <i class="fa-solid fa-check"></i> Đã học
                                                </span>
                                            @else
                                                <span class="status-badge status-todo">Chưa học</span>
                                            @endif
                                        @endunless
                                        <a class="btn-preview" href="{{ route('lessons.show', $lesson) }}">Xem bài học</a>

                                        @if ($isTeacher)
                                            <form method="POST" action="{{ route('lessons.destroy', $lesson) }}"
                                                  onsubmit="return confirm('Xoá bài học này cùng tài liệu và video?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-delete-item">
                                                    <i class="fa-solid fa-trash-can"></i> Xoá
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($isTeacher)
                    <form method="POST" action="{{ route('lessons.store', $classroom) }}"
                          enctype="multipart/form-data" class="teacher-inline-form mt-2">
                        @csrf
                        <h4><i class="fa-solid fa-plus text-primary"></i> Thêm bài học mới</h4>
                        <div class="teacher-form-grid">
                            <div class="teacher-form-field">
                                <label for="lesson-title">Tên bài học</label>
                                <input type="text" id="lesson-title" name="title" value="{{ old('title') }}" required>
                            </div>
                            <div class="teacher-form-field">
                                <label for="lesson-video">Video bài giảng (không bắt buộc)</label>
                                <input type="file" id="lesson-video" name="video" accept="video/*">
                            </div>
                        </div>
                        <div class="teacher-form-field">
                            <label for="lesson-content">Nội dung bài học</label>
                            <textarea id="lesson-content" name="content" rows="3" placeholder="Nội dung bài giảng...">{{ old('content') }}</textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm mt-1">
                            <i class="fa-solid fa-plus"></i> Thêm bài học
                        </button>
                    </form>
                @endif
            </div>

            {{-- ================= BÀI KIỂM TRA ================= --}}
            <div class="content-block">
                <div class="section-title-row">
                    <h3 class="content-block-title">
                        <i class="fa-solid fa-list-check text-success"></i> Nhiệm vụ học tập (Bài tập trắc nghiệm)
                    </h3>
                    <span class="muted">{{ $classroom->quizzes->count() }} bài kiểm tra</span>
                </div>

                @if ($classroom->quizzes->isEmpty())
                    <p class="muted mb-0">Khóa học chưa có bài kiểm tra nào.</p>
                @else
                    <div class="curriculum-chapter">
                        <div class="chapter-header">
                            <span class="chapter-title">
                                <i class="fa-solid fa-clipboard-check text-success"></i> Bài kiểm tra của khóa học
                            </span>
                            <span class="chapter-count">{{ $classroom->quizzes->count() }} bài</span>
                        </div>
                        <div class="lesson-list">
                            @foreach ($classroom->quizzes as $quiz)
                                @php($submission = $isTeacher ? null : $quiz->submissions->first())

                                <div class="lesson-item">
                                    <div class="lesson-left">
                                        <div class="lesson-type-icon type-quiz">
                                            <i class="fa-solid fa-list-check"></i>
                                        </div>
                                        <div>
                                            <a class="lesson-name" href="{{ route('quizzes.show', $quiz) }}">
                                                {{ $quiz->title }}
                                            </a>
                                            <div class="muted" style="font-size: 12.5px;">
                                                {{ $quiz->questions->count() }} câu hỏi &middot; {{ $quiz->duration_minutes }} phút
                                                @if ($isTeacher)
                                                    &middot; {{ $quiz->submissions->count() }} lượt nộp
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    <div class="lesson-right">
                                        @if ($isTeacher)
                                            <span class="status-badge {{ $quiz->is_open ? 'status-done' : 'status-todo' }}">
                                                {{ $quiz->is_open ? 'Đang mở' : 'Đã đóng' }}
                                            </span>
                                            <span class="status-badge status-warn">{{ $quiz->submissions->count() }} lượt nộp</span>
                                            <form method="POST" action="{{ route('quizzes.toggle', $quiz) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn-preview">
                                                    <i class="fa-solid {{ $quiz->is_open ? 'fa-lock' : 'fa-lock-open' }}"></i>
                                                    {{ $quiz->is_open ? 'Đóng bài' : 'Mở bài' }}
                                                </button>
                                            </form>
                                            <a class="btn-preview" href="{{ route('quizzes.show', $quiz) }}">Quản lý</a>
                                            <form method="POST" action="{{ route('quizzes.destroy', $quiz) }}"
                                                  onsubmit="return confirm('Xoá bài kiểm tra này cùng tất cả câu hỏi và bài làm?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-delete-item">
                                                    <i class="fa-solid fa-trash-can"></i> Xoá
                                                </button>
                                            </form>
                                        @elseif ($submission)
                                            <span class="status-badge status-done">
                                                <i class="fa-solid fa-check"></i>
                                                {{ $submission->formattedScore() }}%
                                            </span>
                                            <a class="btn-preview" href="{{ route('quizzes.result', $quiz) }}">Xem kết quả</a>
                                        @elseif (! $quiz->is_open)
                                            <span class="status-badge status-todo">
                                                <i class="fa-solid fa-lock"></i> Đã đóng
                                            </span>
                                        @else
                                            <span class="status-badge status-todo">Chưa làm</span>
                                            <a class="btn btn-primary btn-sm" href="{{ route('quizzes.take', $quiz) }}">
                                                Làm bài
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($isTeacher)
                    <form method="POST" action="{{ route('quizzes.store', $classroom) }}" class="teacher-inline-form mt-2">
                        @csrf
                        <h4><i class="fa-solid fa-plus text-primary"></i> Tạo bài kiểm tra mới</h4>
                        <div class="teacher-form-grid">
                            <div class="teacher-form-field">
                                <label for="quiz-title">Tên bài kiểm tra</label>
                                <input type="text" id="quiz-title" name="title" value="{{ old('title') }}" required>
                            </div>
                            <div class="teacher-form-field">
                                <label for="quiz-duration">Thời gian làm bài (phút)</label>
                                <input type="number" id="quiz-duration" name="duration_minutes" min="1" max="180"
                                       value="{{ old('duration_minutes', 15) }}" required>
                            </div>
                            <div class="teacher-form-field">
                                <label for="quiz-is-open">Trạng thái</label>
                                <select id="quiz-is-open" name="is_open">
                                    <option value="1" @selected(old('is_open', '1') === '1')>Mở ngay cho sinh viên làm</option>
                                    <option value="0" @selected(old('is_open') === '0')>Đóng (mở sau)</option>
                                </select>
                            </div>
                        </div>

                        <div id="inline-quiz-questions" class="mt-2"></div>

                        <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-top: 12px;">
                            <button type="button" id="btn-add-inline-question" class="btn btn-outline btn-sm">
                                <i class="fa-solid fa-circle-plus"></i> Thêm câu hỏi &amp; đáp án
                            </button>
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="fa-solid fa-plus"></i> Tạo bài kiểm tra
                            </button>
                        </div>
                    </form>
                @endif
            </div>

            {{-- ================= HỌC VIÊN (GIẢNG VIÊN) ================= --}}
            @if ($isTeacher)
                @if ($classroom->pendingStudents->isNotEmpty())
                    <div class="content-block">
                        <div class="section-title-row">
                            <h3 class="content-block-title">
                                <i class="fa-solid fa-user-clock text-warning"></i> Yêu cầu chờ duyệt ghi danh
                            </h3>
                            <span class="muted">{{ $classroom->pendingStudents->count() }} yêu cầu</span>
                        </div>

                        <div class="table-wrapper">
                            <table class="quiz-history-table">
                                <thead>
                                    <tr>
                                        <th>Họ tên</th>
                                        <th>Email</th>
                                        <th>Ngày gửi</th>
                                        <th>Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($classroom->pendingStudents as $pendingStudent)
                                        <tr>
                                            <td>{{ $pendingStudent->name }}</td>
                                            <td>{{ $pendingStudent->email }}</td>
                                            <td>{{ $pendingStudent->pivot->created_at?->format('d/m/Y H:i') }}</td>
                                            <td style="display: flex; gap: 6px;">
                                                <form method="POST" action="{{ route('classrooms.students.approve', [$classroom, $pendingStudent]) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="btn btn-primary btn-sm">
                                                        <i class="fa-solid fa-check"></i> Duyệt
                                                    </button>
                                                </form>
                                                <form method="POST" action="{{ route('classrooms.students.reject', [$classroom, $pendingStudent]) }}"
                                                      onsubmit="return confirm('Từ chối yêu cầu của học viên này?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn-delete-item">
                                                        <i class="fa-solid fa-xmark"></i> Từ chối
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                <div class="content-block">
                    <div class="section-title-row">
                        <h3 class="content-block-title">
                            <i class="fa-solid fa-users text-primary"></i> Học viên của khóa học
                        </h3>
                        <span class="muted">{{ $classroom->students->count() }} học viên</span>
                    </div>

                    @if ($classroom->students->isEmpty())
                        <p class="muted mb-0">
                            Chưa có học viên nào tham gia. Hãy chia sẻ mã khóa học
                            <strong class="course-code">{{ $classroom->code }}</strong> cho học viên.
                        </p>
                    @else
                        <div class="table-wrapper">
                            <table class="quiz-history-table">
                                <thead>
                                    <tr>
                                        <th>Họ tên</th>
                                        <th>Email</th>
                                        <th>Bài giảng</th>
                                        <th>Bài kiểm tra</th>
                                        <th>Tiến trình</th>
                                        <th>Ngày tham gia</th>
                                        <th>Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($classroom->students as $student)
                                        @php($pct = $student->progress_percent ?? 0)
                                        <tr>
                                            <td>{{ $student->name }}</td>
                                            <td>{{ $student->email }}</td>
                                            <td>{{ $student->completed_lessons_count ?? 0 }}/{{ $totalLessons }}</td>
                                            <td>{{ $student->completed_quizzes_count ?? 0 }}/{{ $totalQuizzes }}</td>
                                            <td style="min-width: 140px;">
                                                <div class="progress-bar-wrapper" style="gap: 8px; margin: 0;">
                                                    <div class="progress-bar" style="height: 8px;">
                                                        <div class="progress-fill" style="width: {{ $pct }}%;"></div>
                                                    </div>
                                                    <span class="progress-percent" style="font-size: 13px; min-width: 36px;">{{ $pct }}%</span>
                                                </div>
                                            </td>
                                            <td>{{ $student->pivot->created_at?->format('d/m/Y') }}</td>
                                            <td>
                                                <form method="POST" action="{{ route('classrooms.students.remove', [$classroom, $student]) }}"
                                                      onsubmit="return confirm('Xoá học viên {{ $student->name }} khỏi khóa học này?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn-delete-item">
                                                        <i class="fa-solid fa-user-minus"></i> Xoá
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            @endif

        </div>
    </div>
@endsection

@if ($isTeacher)
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var container = document.getElementById('inline-quiz-questions');
                var addBtn = document.getElementById('btn-add-inline-question');
                if (!container || !addBtn) {
                    return;
                }

                var index = 0;

                addBtn.addEventListener('click', function () {
                    var i = index++;
                    var card = document.createElement('div');
                    card.className = 'question-block';
                    card.style.marginTop = '12px';
                    card.innerHTML =
                        '<div class="section-title-row" style="margin-bottom: 8px;">' +
                            '<strong>Câu hỏi #' + (i + 1) + '</strong>' +
                            '<button type="button" class="btn-delete-item btn-remove-inline-q">' +
                                '<i class="fa-solid fa-trash-can"></i> Xoá câu này' +
                            '</button>' +
                        '</div>' +
                        '<div class="teacher-form-field">' +
                            '<label>Nội dung câu hỏi</label>' +
                            '<textarea name="questions[' + i + '][content]" rows="2" required></textarea>' +
                        '</div>' +
                        '<div class="teacher-form-grid" style="margin-top: 8px;">' +
                            '<div class="teacher-form-field"><label>Đáp án A</label><input type="text" name="questions[' + i + '][option_a]" required></div>' +
                            '<div class="teacher-form-field"><label>Đáp án B</label><input type="text" name="questions[' + i + '][option_b]" required></div>' +
                            '<div class="teacher-form-field"><label>Đáp án C</label><input type="text" name="questions[' + i + '][option_c]" required></div>' +
                            '<div class="teacher-form-field"><label>Đáp án D</label><input type="text" name="questions[' + i + '][option_d]" required></div>' +
                            '<div class="teacher-form-field">' +
                                '<label>Đáp án đúng</label>' +
                                '<select name="questions[' + i + '][correct_option]" required>' +
                                    '<option value="A">A</option>' +
                                    '<option value="B">B</option>' +
                                    '<option value="C">C</option>' +
                                    '<option value="D">D</option>' +
                                '</select>' +
                            '</div>' +
                        '</div>';

                    card.querySelector('.btn-remove-inline-q').addEventListener('click', function () {
                        card.remove();
                    });

                    container.appendChild(card);
                });
            });
        </script>
    @endpush
@endif
