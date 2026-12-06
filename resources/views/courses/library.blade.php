@extends('layouts.app')

@section('title', 'Thư viện khóa học')

@php($isTeacher = auth()->user()->isTeacher())
@php($selectedCategory = $category !== 'all' ? $categories->firstWhere('slug', $category) : null)

@section('hero')
    <section class="courses-hero-banner" style="background: linear-gradient(135deg, #b91c1c 0%, #ea580c 100%);">
        <div class="container">
            <div class="courses-hero-content">
                <h1><i class="fa-solid fa-fire text-warning"></i> Thư Viện Khóa Học</h1>
                <p>Khám phá toàn bộ khóa học hiện có trên hệ thống và ghi danh học tập ngay.</p>
            </div>
        </div>
    </section>
@endsection

@section('content')
    @include('partials.course-filter', [
        'actionRoute' => route('courses.library'),
        'searchPlaceholder' => 'Tìm tên khóa học...',
        'totalCourses' => $totalCourses,
    ])

    <div class="results-count">
        Hiển thị <strong>{{ $classrooms->count() }}</strong> / <strong>{{ $classrooms->total() }}</strong> khóa học hiện có
        @if ($search !== '')
            cho từ khóa "<strong>{{ $search }}</strong>"
        @endif
        @if ($selectedCategory)
            trong danh mục "<strong>{{ $selectedCategory->name }}</strong>"
        @endif
    </div>

    @if ($classrooms->isEmpty())
        <div class="empty-state">
            <div class="empty-state-icon"><i class="fa-solid fa-book-open"></i></div>
            <h3>Không tìm thấy khóa học phù hợp</h3>
            <p>Thử xóa bộ lọc hoặc tìm với từ khóa khác để xem các khóa học hiện có.</p>
            @if ($search !== '' || $category !== 'all')
                <a class="btn btn-outline" href="{{ route('courses.library') }}">
                    <i class="fa-solid fa-rotate-left"></i> Xóa bộ lọc
                </a>
            @endif
        </div>
    @else
        <div class="course-grid">
            @foreach ($classrooms as $classroom)
                @include('partials.course-card', [
                    'classroom' => $classroom,
                    'libraryMode' => ! $isTeacher,
                ])
            @endforeach
        </div>

        @if ($classrooms->hasPages())
            <div class="pagination">
                @if ($classrooms->onFirstPage())
                    <span class="page-btn disabled"><i class="fa-solid fa-angle-left"></i></span>
                @else
                    <a href="{{ $classrooms->previousPageUrl() }}" class="page-btn"><i class="fa-solid fa-angle-left"></i></a>
                @endif

                @for ($page = 1; $page <= $classrooms->lastPage(); $page++)
                    <a href="{{ $classrooms->url($page) }}"
                       class="page-btn {{ $page === $classrooms->currentPage() ? 'active' : '' }}">
                        {{ $page }}
                    </a>
                @endfor

                @if ($classrooms->hasMorePages())
                    <a href="{{ $classrooms->nextPageUrl() }}" class="page-btn"><i class="fa-solid fa-angle-right"></i></a>
                @else
                    <span class="page-btn disabled"><i class="fa-solid fa-angle-right"></i></span>
                @endif
            </div>
        @endif
    @endif
@endsection
