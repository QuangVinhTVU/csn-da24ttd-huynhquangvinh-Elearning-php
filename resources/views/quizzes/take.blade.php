@extends('layouts.app')

@section('title', 'Làm bài: '.$quiz->title)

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
                    <span>Làm bài</span>
                </div>
            </div>

            <div class="courses-hero-content">
                <h1><i class="fa-solid fa-pen-to-square"></i> {{ $quiz->title }}</h1>
                <p>
                    Lớp: {{ $quiz->classroom->name }} &middot;
                    {{ $quiz->questions->count() }} câu hỏi &middot;
                    Thời gian: {{ $quiz->duration_minutes }} phút
                </p>
            </div>
        </div>
    </section>
@endsection

@section('content')
    <form method="POST" action="{{ route('quizzes.submit', $quiz) }}"
          onsubmit="return confirm('Nộp bài ngay? Bạn chỉ được làm bài một lần.');">
        @csrf

        <div class="course-detail-layout">
            <div class="course-main-content">
                <div class="content-block">
                    <div class="section-title-row">
                        <h3 class="content-block-title">
                            <i class="fa-solid fa-circle-question text-primary"></i> Câu hỏi trắc nghiệm
                        </h3>
                        <span class="muted">{{ $quiz->questions->count() }} câu hỏi</span>
                    </div>

                    @foreach ($quiz->questions as $index => $question)
                        <div class="question-block">
                            <h4>Câu {{ $index + 1 }}: {{ $question->content }}</h4>

                            @foreach ($question->options() as $label => $option)
                                <label class="option">
                                    <input type="radio" name="answers[{{ $question->id }}]" value="{{ $label }}"
                                           @checked(old('answers.'.$question->id) === $label)>
                                    <span><strong>{{ $label }}.</strong> {{ $option }}</span>
                                </label>
                            @endforeach
                        </div>
                    @endforeach
                </div>

                <div class="flex-between">
                    <a class="btn btn-outline" href="{{ route('quizzes.show', $quiz) }}">
                        <i class="fa-solid fa-arrow-left"></i> Quay lại
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-paper-plane"></i> Nộp bài
                    </button>
                </div>
            </div>
        </div>
    </form>
@endsection
