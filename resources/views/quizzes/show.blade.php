@extends('layouts.app')

@section('title', $quiz->title)

@php($isTeacher = $quiz->isManagedBy(auth()->user()))

@section('hero')
    <section class="courses-hero-banner" style="padding: 28px 0;">
        <div class="container">
            <div class="breadcrumb-nav" style="padding: 0 0 10px; color: #cbd5e1;">
                <div class="breadcrumb-list">
                    <a href="{{ route('dashboard') }}">Trang chủ</a>
                    <i class="fa-solid fa-chevron-right breadcrumb-separator"></i>
                    <a href="{{ route('classrooms.show', $quiz->classroom) }}">{{ $quiz->classroom->name }}</a>
                    <i class="fa-solid fa-chevron-right breadcrumb-separator"></i>
                    <span>{{ $quiz->title }}</span>
                </div>
            </div>

            <div class="courses-hero-content">
                <h1><i class="fa-solid fa-list-check"></i> {{ $quiz->title }}</h1>
                <p>
                    Lớp: {{ $quiz->classroom->name }} &middot;
                    {{ $quiz->questions->count() }} câu hỏi &middot;
                    {{ $quiz->duration_minutes }} phút
                    @if ($isTeacher)
                        &middot; {{ $quiz->submissions->count() }} lượt nộp
                    @endif
                </p>
            </div>

            @if ($isTeacher)
                <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-top: 14px;">
                    <form method="POST" action="{{ route('quizzes.toggle', $quiz) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn {{ $quiz->is_open ? 'btn-outline' : 'btn-primary' }} btn-sm">
                            <i class="fa-solid {{ $quiz->is_open ? 'fa-lock' : 'fa-lock-open' }}"></i>
                            {{ $quiz->is_open ? 'Đóng bài kiểm tra' : 'Mở bài kiểm tra' }}
                        </button>
                    </form>
                    <form method="POST" action="{{ route('quizzes.destroy', $quiz) }}"
                          onsubmit="return confirm('Xoá bài kiểm tra này cùng tất cả câu hỏi và bài làm?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm">
                            <i class="fa-solid fa-trash-can"></i> Xoá bài kiểm tra
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </section>
@endsection

@section('content')
    <div class="course-detail-layout">
        <div class="course-main-content">

            {{-- ================= HỌC VIÊN ================= --}}
            @unless ($isTeacher)
                <div class="content-block">
                    @if ($submission)
                        <div class="score-hero">
                            <p class="muted">Bạn đã hoàn thành bài kiểm tra này</p>
                            <div class="score-number {{ $submission->score >= 50 ? 'score-pass' : 'score-fail' }}">
                                {{ $submission->formattedScore() }}%
                            </div>
                            <p class="muted">Nộp lúc {{ $submission->created_at->format('d/m/Y H:i') }}</p>
                            <a class="btn btn-primary" href="{{ route('quizzes.result', $quiz) }}">
                                <i class="fa-solid fa-chart-simple"></i> Xem kết quả chi tiết
                            </a>
                        </div>
                    @elseif (! $quiz->is_open)
                        <div class="empty-state" style="margin: 0;">
                            <div class="empty-state-icon"><i class="fa-solid fa-lock"></i></div>
                            <h3>Bài kiểm tra hiện đang đóng</h3>
                            <p>Giảng viên chưa mở hoặc đã đóng bài kiểm tra này. Vui lòng quay lại sau.</p>
                            <a class="btn btn-outline" href="{{ route('classrooms.show', $quiz->classroom) }}">
                                Quay lại khóa học
                            </a>
                        </div>
                    @elseif ($quiz->questions->isEmpty())
                        <div class="empty-state" style="margin: 0;">
                            <div class="empty-state-icon"><i class="fa-solid fa-list-check"></i></div>
                            <h3>Bài kiểm tra chưa có câu hỏi</h3>
                            <p>Giảng viên chưa thêm câu hỏi cho bài kiểm tra này. Vui lòng quay lại sau.</p>
                            <a class="btn btn-outline" href="{{ route('classrooms.show', $quiz->classroom) }}">
                                Quay lại khóa học
                            </a>
                        </div>
                    @else
                        <h3 class="content-block-title">
                            <i class="fa-solid fa-clipboard-question text-primary"></i> Sẵn sàng làm bài?
                        </h3>
                        <p class="lms-desc-text">
                            Bài kiểm tra gồm <strong>{{ $quiz->questions->count() }}</strong> câu hỏi trắc nghiệm,
                            thời gian làm bài <strong>{{ $quiz->duration_minutes }} phút</strong>.
                        </p>
                        <p class="muted">Mỗi câu hỏi chỉ có một đáp án đúng. Bạn chỉ được làm bài một lần.</p>
                        <a class="btn btn-primary" href="{{ route('quizzes.take', $quiz) }}">
                            <i class="fa-solid fa-play"></i> Bắt đầu làm bài
                        </a>
                    @endif
                </div>
            @endunless

            {{-- ================= GIẢNG VIÊN: CÂU HỎI ================= --}}
            @if ($isTeacher)
                <div class="content-block">
                    <div class="section-title-row">
                        <h3 class="content-block-title">
                            <i class="fa-solid fa-circle-question text-primary"></i> Danh sách câu hỏi
                        </h3>
                        <span class="muted">{{ $quiz->questions->count() }} câu</span>
                    </div>

                    @if ($quiz->questions->isEmpty())
                        <p class="muted mb-0">Chưa có câu hỏi nào. Hãy thêm câu hỏi ở biểu mẫu bên dưới.</p>
                    @else
                        @foreach ($quiz->questions as $index => $question)
                            <div class="question-block">
                                <div class="section-title-row" style="margin-bottom: 10px;">
                                    <h4 style="margin-bottom: 0;">Câu {{ $index + 1 }}: {{ $question->content }}</h4>
                                    <form method="POST" action="{{ route('questions.destroy', $question) }}"
                                          onsubmit="return confirm('Xoá câu hỏi này?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-delete-item">
                                            <i class="fa-solid fa-trash-can"></i> Xoá
                                        </button>
                                    </form>
                                </div>

                                @foreach ($question->options() as $label => $option)
                                    <div class="option">
                                        <strong>{{ $label }}.</strong>
                                        <span class="{{ $label === $question->correct_option ? 'correct-option' : '' }}">
                                            {{ $option }}
                                            @if ($label === $question->correct_option)
                                                <span class="status-badge status-done" style="margin-left: 6px;">Đáp án đúng</span>
                                            @endif
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    @endif

                    <form method="POST" action="{{ route('questions.store', $quiz) }}" class="teacher-inline-form mt-2">
                        @csrf
                        <h4><i class="fa-solid fa-plus text-primary"></i> Thêm câu hỏi mới</h4>

                        <div class="form-group">
                            <label for="question-content">Nội dung câu hỏi</label>
                            <textarea id="question-content" name="content" rows="2" required>{{ old('content') }}</textarea>
                        </div>

                        <div class="teacher-form-grid">
                            <div class="teacher-form-field">
                                <label for="option-a">Đáp án A</label>
                                <input type="text" id="option-a" name="option_a" value="{{ old('option_a') }}" required>
                            </div>
                            <div class="teacher-form-field">
                                <label for="option-b">Đáp án B</label>
                                <input type="text" id="option-b" name="option_b" value="{{ old('option_b') }}" required>
                            </div>
                            <div class="teacher-form-field">
                                <label for="option-c">Đáp án C</label>
                                <input type="text" id="option-c" name="option_c" value="{{ old('option_c') }}" required>
                            </div>
                            <div class="teacher-form-field">
                                <label for="option-d">Đáp án D</label>
                                <input type="text" id="option-d" name="option_d" value="{{ old('option_d') }}" required>
                            </div>
                            <div class="teacher-form-field">
                                <label for="correct-option">Đáp án đúng</label>
                                <select id="correct-option" name="correct_option" required>
                                    <option value="A" @selected(old('correct_option') === 'A')>A</option>
                                    <option value="B" @selected(old('correct_option') === 'B')>B</option>
                                    <option value="C" @selected(old('correct_option') === 'C')>C</option>
                                    <option value="D" @selected(old('correct_option') === 'D')>D</option>
                                </select>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-sm mt-1">
                            <i class="fa-solid fa-plus"></i> Thêm câu hỏi
                        </button>
                    </form>
                </div>

                <div class="content-block">
                    <div class="section-title-row">
                        <h3 class="content-block-title">
                            <i class="fa-solid fa-file-circle-check text-success"></i> Bài làm của học viên
                        </h3>
                        <span class="muted">{{ $quiz->submissions->count() }} lượt nộp</span>
                    </div>

                    @if ($quiz->submissions->isEmpty())
                        <p class="muted mb-0">Chưa có học viên nào nộp bài.</p>
                    @else
                        <div class="table-wrapper">
                            <table class="quiz-history-table">
                                <thead>
                                    <tr>
                                        <th>Học viên</th>
                                        <th>Email</th>
                                        <th>Điểm</th>
                                        <th>Thời điểm nộp</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($quiz->submissions as $item)
                                        <tr>
                                            <td>{{ $item->student->name }}</td>
                                            <td>{{ $item->student->email }}</td>
                                            <td>
                                                <span class="score-badge {{ $item->score >= 50 ? 'score-high' : 'score-medium' }}">
                                                    {{ $item->formattedScore() }}%
                                                </span>
                                            </td>
                                            <td>{{ $item->created_at->format('d/m/Y H:i') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            @endif

            <div class="mt-1">
                <a class="btn btn-outline" href="{{ route('classrooms.show', $quiz->classroom) }}">
                    <i class="fa-solid fa-arrow-left"></i> Quay lại khóa học
                </a>
            </div>
        </div>
    </div>
@endsection
