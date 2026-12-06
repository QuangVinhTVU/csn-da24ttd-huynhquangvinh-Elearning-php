@extends('layouts.app')

@section('title', 'Kết quả: '.$quiz->title)

@section('hero')
    <section class="courses-hero-banner" style="padding: 28px 0;">
        <div class="container">
            <div class="breadcrumb-nav" style="padding: 0 0 10px; color: #cbd5e1;">
                <div class="breadcrumb-list">
                    <a href="{{ route('dashboard') }}">Trang chủ</a>
                    <i class="fa-solid fa-chevron-right breadcrumb-separator"></i>
                    <a href="{{ route('classrooms.show', $quiz->classroom) }}">{{ $quiz->classroom->name }}</a>
                    <i class="fa-solid fa-chevron-right breadcrumb-separator"></i>
                    <a href="{{ route('quizzes.show', $quiz) }}">{{ $quiz->title }}</a>
                    <i class="fa-solid fa-chevron-right breadcrumb-separator"></i>
                    <span>Kết quả</span>
                </div>
            </div>

            <div class="courses-hero-content">
                <h1><i class="fa-solid fa-square-poll-vertical"></i> Kết quả bài kiểm tra</h1>
                <p>{{ $quiz->title }} &middot; Lớp {{ $quiz->classroom->name }}</p>
            </div>
        </div>
    </section>
@endsection

@section('content')
    <div class="course-detail-layout">
        <div class="course-main-content">

            <div class="content-block">
                <div class="score-hero">
                    <p class="muted">Kết quả của bạn</p>
                    <div class="score-number {{ $submission->score >= 50 ? 'score-pass' : 'score-fail' }}">
                        {{ $submission->formattedScore() }}%
                    </div>
                    <p>
                        Trả lời đúng <strong>{{ $correct }}</strong> / <strong>{{ $quiz->questions->count() }}</strong> câu
                    </p>
                    <p class="muted">Nộp lúc {{ $submission->created_at->format('d/m/Y H:i') }}</p>

                    <div class="mt-2">
                        <a class="btn btn-primary" href="{{ route('classrooms.show', $quiz->classroom) }}">
                            <i class="fa-solid fa-arrow-left"></i> Quay lại khóa học
                        </a>
                    </div>
                </div>
            </div>

            <div class="content-block">
                <div class="section-title-row">
                    <h3 class="content-block-title">
                        <i class="fa-solid fa-list-check text-success"></i> Chi tiết bài làm
                    </h3>
                    <span class="muted">{{ $quiz->questions->count() }} câu hỏi</span>
                </div>

                @foreach ($quiz->questions as $index => $question)
                    @php($chosen = $submission->answers[$question->id] ?? null)
                    @php($isCorrect = $chosen === $question->correct_option)

                    <div class="question-block">
                        <h4>
                            Câu {{ $index + 1 }}: {{ $question->content }}
                            <span class="status-badge {{ $isCorrect ? 'status-done' : 'status-warn' }}">
                                <i class="fa-solid {{ $isCorrect ? 'fa-check' : 'fa-xmark' }}"></i>
                                {{ $isCorrect ? 'Đúng' : 'Sai' }}
                            </span>
                        </h4>

                        @foreach ($question->options() as $label => $option)
                            @php($isChosen = $chosen === $label)

                            <div class="option">
                                <strong>{{ $label }}.</strong>
                                <span class="{{ $label === $question->correct_option ? 'correct-option' : '' }}">
                                    {{ $option }}

                                    @if ($isChosen)
                                        <span class="status-badge badge-pending" style="margin-left: 6px;">Bạn chọn</span>
                                    @endif

                                    @if ($label === $question->correct_option)
                                        <span class="status-badge status-done" style="margin-left: 6px;">Đáp án đúng</span>
                                    @endif
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection
