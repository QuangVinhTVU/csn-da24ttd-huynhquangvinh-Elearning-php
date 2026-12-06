@php($isTeacher = auth()->user()->isTeacher())
@php($isManaged = $isTeacher && $classroom->teacher_id === auth()->id())
@php($isLibrary = ! empty($libraryMode))
@php($isEnrolled = $isLibrary ? (bool) ($classroom->is_enrolled ?? false) : true)

<div class="course-card">
    @if ($isManaged || (! $isTeacher && $isEnrolled))
        <a href="{{ route('classrooms.show', $classroom) }}"
           class="card-banner"
           style="background: {{ $classroom->categoryGradient() }};"
           title="Xem chi tiết khóa học">
            <i class="{{ $classroom->categoryIcon() }}"></i>
            <span class="card-badge">{{ $classroom->categoryLabel() }}</span>
        </a>
    @else
        <div class="card-banner"
             style="background: {{ $classroom->categoryGradient() }};"
             title="{{ $classroom->name }}">
            <i class="{{ $classroom->categoryIcon() }}"></i>
            <span class="card-badge">{{ $classroom->categoryLabel() }}</span>
        </div>
    @endif

    <div class="card-body">
        <span class="category-tag">{{ $classroom->categoryLabel() }}</span>

        <h3 class="course-title">
            @if ($isManaged || (! $isTeacher && $isEnrolled))
                <a href="{{ route('classrooms.show', $classroom) }}">{{ $classroom->name }}</a>
            @else
                <span>{{ $classroom->name }}</span>
            @endif
        </h3>

        <p class="course-desc">
            {{ \Illuminate\Support\Str::limit($classroom->description ?: 'Khóa học chưa có mô tả chi tiết.', 150) }}
        </p>

        <div class="instructor">
            <i class="fa-solid fa-key"></i>
            <span>Mã khóa học: <span class="course-code">{{ $classroom->code }}</span></span>
        </div>

        @unless ($isTeacher)
            <div class="instructor">
                <i class="fa-solid fa-user-tie"></i>
                <span>Giảng viên: {{ $classroom->teacher->name }}</span>
            </div>
        @endunless

        <div class="course-meta-line">
            <span><i class="fa-solid fa-book"></i> {{ $classroom->lessons_count }} bài học</span>
            <span><i class="fa-solid fa-list-check"></i> {{ $classroom->quizzes_count }} bài kiểm tra</span>
            @if ($isTeacher)
                <span><i class="fa-solid fa-users"></i> {{ $classroom->students_count }} học viên</span>
            @endif
        </div>

        @php($totalItems = $classroom->lessons_count + $classroom->quizzes_count)
        @php($completedItems = (int) ($classroom->completed_lessons ?? 0) + (int) ($classroom->completed_quizzes ?? 0))
        @if (! $isLibrary && ! $isTeacher && $totalItems > 0)
            <div class="course-progress-mini">
                <div class="progress-label">
                    <span>Tiến độ học tập</span>
                    <span>{{ $completedItems }}/{{ $totalItems }} mục ({{ $classroom->student_progress }}%)</span>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: {{ $classroom->student_progress }}%;"></div>
                </div>
            </div>
        @endif
    </div>

    <div class="card-footer" id="enroll-{{ $classroom->id }}">
        @if ($isManaged)
            <span class="badge-enrolled"><i class="fa-solid fa-chalkboard-user"></i> Giảng viên</span>
            <a class="btn btn-primary btn-sm" href="{{ route('classrooms.show', $classroom) }}">
                <i class="fa-solid fa-gear"></i> Quản lý
            </a>
        @elseif ($isTeacher)
            <span class="badge-free"><i class="fa-solid fa-user-tie"></i> {{ $classroom->teacher->name }}</span>
            <span class="muted" style="font-size: 13px;">{{ $classroom->students_count }} học viên</span>
        @elseif ($isLibrary && ! $isEnrolled)
            @if (! empty($classroom->is_pending))
                <span class="status-badge status-warn"><i class="fa-solid fa-clock"></i> Chờ giảng viên duyệt</span>
            @elseif ($classroom->isPrivate())
                <span class="badge-free"><i class="fa-solid fa-lock"></i> Riêng tư</span>
                <button type="button" class="btn btn-primary btn-sm btn-open-enroll-modal"
                        data-enroll-url="{{ route('classrooms.enroll', $classroom) }}"
                        data-course-name="{{ $classroom->name }}"
                        data-has-password="{{ $classroom->hasEnrollmentPassword() ? '1' : '0' }}">
                    <i class="fa-solid fa-user-plus"></i> Ghi danh tôi
                </button>
            @else
                <span class="badge-free"><i class="fa-solid fa-users"></i> {{ $classroom->students_count }} học viên</span>
                <form method="POST" action="{{ route('classrooms.enroll', $classroom) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-user-plus"></i> Ghi danh tôi
                    </button>
                </form>
            @endif
        @else
            <span class="badge-enrolled"><i class="fa-solid fa-circle-check"></i> Đã ghi danh</span>
            <a class="btn btn-primary btn-sm" href="{{ route('classrooms.show', $classroom) }}">
                Vào học <i class="fa-solid fa-arrow-right"></i>
            </a>
        @endif
    </div>
</div>
