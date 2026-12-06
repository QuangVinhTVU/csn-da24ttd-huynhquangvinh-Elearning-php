@extends('layouts.app')

@section('title', $lesson->title)

@php($isTeacher = $lesson->isManagedBy(auth()->user()))

@section('hero')
    <section class="courses-hero-banner" style="padding: 28px 0;">
        <div class="container">
            <div class="breadcrumb-nav" style="padding: 0 0 10px; color: #cbd5e1;">
                <div class="breadcrumb-list">
                    <a href="{{ route('dashboard') }}">Trang chủ</a>
                    <i class="fa-solid fa-chevron-right breadcrumb-separator"></i>
                    <a href="{{ route('classrooms.show', $lesson->classroom) }}">{{ $lesson->classroom->name }}</a>
                    <i class="fa-solid fa-chevron-right breadcrumb-separator"></i>
                    <span>{{ $lesson->title }}</span>
                </div>
            </div>

            <div class="courses-hero-content">
                <h1><i class="fa-solid fa-circle-play"></i> {{ $lesson->title }}</h1>
                <p>
                    Khóa học: {{ $lesson->classroom->name }} &middot;
                    Giảng viên: {{ $lesson->classroom->teacher->name }}
                </p>
            </div>
        </div>
    </section>
@endsection

@section('content')
    <div class="course-detail-layout">
        <div class="course-main-content">

            @if ($lesson->hasVideo())
                <div class="content-block">
                    <h3 class="content-block-title">
                        <i class="fa-solid fa-video text-primary"></i> Video bài giảng
                    </h3>
                    <div class="video-player-box">
                        <video id="lessonVideoPlayer" controls preload="metadata" src="{{ route('lessons.video', $lesson) }}"></video>
                    </div>
                </div>
            @endif

            <div class="content-block">
                <div class="section-title-row">
                    <h3 class="content-block-title">
                        <i class="fa-solid fa-file-lines text-primary"></i> Nội dung bài học
                    </h3>

                    @if ($isTeacher)
                        <form method="POST" action="{{ route('lessons.destroy', $lesson) }}"
                              onsubmit="return confirm('Xoá bài học này cùng tài liệu và video?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">
                                <i class="fa-solid fa-trash-can"></i> Xoá bài học
                            </button>
                        </form>
                    @endif
                </div>

                @if ($lesson->content)
                    <div class="lms-desc-text" style="white-space: pre-line;">{{ $lesson->content }}</div>
                @else
                    <p class="muted mb-0">Bài học chưa có nội dung văn bản.</p>
                @endif
            </div>

            <div class="mt-1" style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                <a class="btn btn-outline" href="{{ route('classrooms.show', $lesson->classroom) }}">
                    <i class="fa-solid fa-arrow-left"></i> Quay lại khóa học
                </a>

                @unless ($isTeacher)
                    @if ($isCompleted)
                        <span class="status-badge status-done" id="lessonCompletedBadge">
                            <i class="fa-solid fa-circle-check"></i> Đã hoàn thành bài giảng
                        </span>
                    @else
                        <form method="POST" action="{{ route('lessons.complete', $lesson) }}" id="lessonCompleteForm">
                            @csrf
                            <button type="submit" class="btn btn-primary">
                                <i class="fa-solid fa-circle-check"></i> Đánh dấu đã hoàn thành
                            </button>
                        </form>
                    @endif
                @endunless
            </div>
        </div>
    </div>
@endsection

@if (! $isTeacher && $lesson->hasVideo() && ! $isCompleted)
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var video = document.getElementById('lessonVideoPlayer');
                if (!video) {
                    return;
                }

                var sent = false;
                video.addEventListener('ended', function () {
                    if (sent) {
                        return;
                    }
                    sent = true;

                    fetch('{{ route('lessons.complete', $lesson) }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        }
                    }).then(function (res) {
                        if (res.ok) {
                            window.location.reload();
                        }
                    });
                });
            });
        </script>
    @endpush
@endif
