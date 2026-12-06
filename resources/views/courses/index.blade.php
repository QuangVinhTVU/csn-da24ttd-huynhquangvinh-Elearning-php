@extends('layouts.app')

@section('title', auth()->user()->isTeacher() ? 'Quản lý khóa học' : 'Khóa học của tôi')

@php($isTeacher = auth()->user()->isTeacher())
@php($selectedCategory = $category !== 'all' ? $categories->firstWhere('slug', $category) : null)

@section('hero')
    <section class="courses-hero-banner">
        <div class="container">
            <div class="courses-hero-content">
                <h1>
                    <i class="fa-solid fa-graduation-cap"></i>
                    {{ $isTeacher ? 'Quản Lý Khóa Học' : 'Khóa Học Của Tôi' }}
                </h1>
                <p>
                    {{ $isTeacher
                        ? 'Quản lý toàn bộ khóa học, bài giảng và bài kiểm tra mà bạn phụ trách.'
                        : 'Tất cả khóa học bạn đã tham gia, sắp xếp theo danh mục và tìm kiếm nhanh.' }}
                </p>
            </div>
        </div>
    </section>
@endsection

@section('content')
    @include('partials.class-action', ['collapsible' => true])

    @include('partials.course-filter', [
        'actionRoute' => route('courses.index'),
        'searchPlaceholder' => 'Tìm trong khóa học của tôi...',
    ])

    <div class="results-count">
        Hiển thị <strong>{{ $classrooms->count() }}</strong>
        {{ $isTeacher ? 'khóa học' : 'khóa học đã ghi danh' }}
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
            <p>
                {{ $search !== '' || $category !== 'all'
                    ? 'Thử xóa bộ lọc hoặc tìm với từ khóa khác để xem các khóa học của bạn.'
                    : ($isTeacher
                        ? 'Hãy tạo khóa học đầu tiên, sau đó chia sẻ mã khóa học cho học viên.'
                        : 'Hãy nhập mã khóa học do giảng viên cung cấp để tham gia khóa học đầu tiên.') }}
            </p>
            @if ($search !== '' || $category !== 'all')
                <a class="btn btn-outline" href="{{ route('courses.index') }}">
                    <i class="fa-solid fa-rotate-left"></i> Xóa bộ lọc
                </a>
            @else
                <a class="btn btn-primary" href="#{{ $isTeacher ? 'create-class' : 'join-class' }}">
                    <i class="fa-solid {{ $isTeacher ? 'fa-plus' : 'fa-user-plus' }}"></i>
                    {{ $isTeacher ? 'Tạo khóa học' : 'Tham gia khóa học' }}
                </a>
            @endif
        </div>
    @else
        <div class="course-grid">
            @foreach ($classrooms as $classroom)
                @include('partials.course-card', ['classroom' => $classroom])
            @endforeach
        </div>
    @endif
@endsection
