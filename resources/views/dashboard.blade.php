@extends('layouts.app')

@section('title', 'Trang chủ')

@php($isTeacher = auth()->user()->isTeacher())

@section('hero')
    <section class="hero-section">
        <div class="hero-container">
            <div class="hero-content">
                <span class="sub-badge">
                    <i class="fa-solid fa-user-shield"></i> {{ auth()->user()->roleLabel() }}
                </span>
                <h1 class="hero-title">
                    {{ $isTeacher ? 'Quản Lý Khóa Học Của Bạn' : 'Nền Tảng Học Trực Tuyến Thu Nhỏ' }}
                </h1>
                <p class="hero-desc">
                    @if ($isTeacher)
                        Tạo khóa học, chia sẻ mã tham gia, đăng tải bài giảng, tài liệu và bài kiểm tra
                        để học viên học tập mọi lúc, mọi nơi.
                    @else
                        Xem video bài giảng, tải tài liệu học tập, làm bài kiểm tra trắc nghiệm và
                        theo dõi tiến độ học tập của bạn ngay trên hệ thống.
                    @endif
                </p>
                <div class="hero-buttons">
                    <a href="{{ $isTeacher ? route('courses.index') : '#featured-courses' }}" class="btn btn-primary">
                        <i class="fa-solid {{ $isTeacher ? 'fa-book-open' : 'fa-compass' }}"></i>
                        {{ $isTeacher ? 'Quản lý khóa học' : 'Khám phá khóa học' }}
                    </a>
                    <a href="#{{ $isTeacher ? 'create-class' : 'join-class' }}" class="btn btn-outline">
                        <i class="fa-solid {{ $isTeacher ? 'fa-plus' : 'fa-user-plus' }}"></i>
                        {{ $isTeacher ? 'Tạo khóa học' : 'Tham gia bằng mã' }}
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('content')
    @if (! $isTeacher && $featuredClassrooms->isNotEmpty())
        <section id="featured-courses" style="margin-bottom: 36px;">
            <div class="section-header">
                <div>
                    <h2><i class="fa-solid fa-fire text-danger"></i> Khóa học nổi bật</h2>
                    <p class="section-subtitle">Khám phá và ghi danh ngay vào các khóa học hiện có trên hệ thống.</p>
                </div>
                <a href="{{ route('courses.library') }}" class="btn btn-outline btn-sm">
                    Xem tất cả khóa học
                </a>
            </div>

            <div class="course-grid">
                @foreach ($featuredClassrooms as $classroom)
                    @include('partials.course-card', [
                        'classroom' => $classroom,
                        'libraryMode' => true,
                    ])
                @endforeach
            </div>
        </section>
    @endif

    @include('partials.class-action')

    @if ($isTeacher)
        <div class="section-header">
            <div>
                <h2><i class="fa-solid fa-book-open text-primary"></i> Khóa học tôi quản lý</h2>
                <p class="section-subtitle">Danh sách các khóa học bạn đang phụ trách.</p>
            </div>
            <a href="{{ route('courses.index') }}" class="btn btn-outline btn-sm">
                Xem tất cả
            </a>
        </div>

        @if ($classrooms->isEmpty())
            <div class="empty-state">
                <div class="empty-state-icon"><i class="fa-solid fa-book-open"></i></div>
                <h3>Bạn chưa tạo khóa học nào</h3>
                <p>Hãy tạo khóa học đầu tiên, sau đó chia sẻ mã khóa học cho học viên để bắt đầu giảng dạy.</p>
                <a class="btn btn-primary" href="#create-class">
                    <i class="fa-solid fa-plus"></i> Tạo khóa học
                </a>
            </div>
        @else
            <div class="course-grid">
                @foreach ($classrooms as $classroom)
                    @include('partials.course-card', ['classroom' => $classroom])
                @endforeach
            </div>
        @endif
    @endif
@endsection
