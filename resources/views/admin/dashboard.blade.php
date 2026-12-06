@extends('layouts.app')

@section('title', 'Quản trị hệ thống')

@section('hero')
    <section class="hero-section">
        <div class="hero-container">
            <div class="hero-content">
                <span class="sub-badge">
                    <i class="fa-solid fa-user-shield"></i> Quản trị viên
                </span>
                <h1 class="hero-title">Bảng Điều Khiển Quản Trị</h1>
                <p class="hero-desc">
                    Quản lý tài khoản Giảng viên, Học viên, tạo khóa học mới và phân công giảng viên, học viên cho từng khóa học.
                </p>
                <div class="hero-buttons">
                    <a href="{{ route('admin.users.index') }}" class="btn btn-primary">
                        <i class="fa-solid fa-users-gear"></i> Quản lý tài khoản
                    </a>
                    <a href="{{ route('admin.courses.index') }}" class="btn btn-outline">
                        <i class="fa-solid fa-book-open"></i> Quản lý khóa học
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('content')
    <div class="profile-stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); margin-bottom: 28px;">
        <div class="stat-item" style="background: #fff; padding: 20px; border-radius: 12px; border: 1px solid #e2e8f0;">
            <h4>{{ $stats['teachers'] }}</h4>
            <span>Giảng viên</span>
        </div>
        <div class="stat-item" style="background: #fff; padding: 20px; border-radius: 12px; border: 1px solid #e2e8f0;">
            <h4>{{ $stats['students'] }}</h4>
            <span>Học viên</span>
        </div>
        <div class="stat-item" style="background: #fff; padding: 20px; border-radius: 12px; border: 1px solid #e2e8f0;">
            <h4>{{ $stats['courses'] }}</h4>
            <span>Khóa học</span>
        </div>
        <div class="stat-item" style="background: #fff; padding: 20px; border-radius: 12px; border: 1px solid #e2e8f0;">
            <h4>{{ $stats['categories'] }}</h4>
            <span>Danh mục</span>
        </div>
    </div>

    <div class="content-block">
        <div class="section-title-row">
            <h3 class="content-block-title"><i class="fa-solid fa-users text-primary"></i> Tài khoản mới nhất</h3>
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline btn-sm">Xem tất cả</a>
        </div>
        <div class="table-wrapper">
            <table class="quiz-history-table">
                <thead>
                    <tr>
                        <th>Mã</th>
                        <th>Họ tên</th>
                        <th>Email</th>
                        <th>Vai trò</th>
                        <th>Khoa</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recentUsers as $user)
                        <tr>
                            <td><strong>{{ $user->userCode() }}</strong></td>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->roleLabel() }}</td>
                            <td>{{ $user->faculty ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="content-block">
        <div class="section-title-row">
            <h3 class="content-block-title"><i class="fa-solid fa-book-open text-success"></i> Khóa học mới nhất</h3>
            <a href="{{ route('admin.courses.index') }}" class="btn btn-outline btn-sm">Quản lý chi tiết</a>
        </div>
        @if ($recentCourses->isEmpty())
            <p class="muted mb-0">Chưa có khóa học nào trong hệ thống.</p>
        @else
            <div class="table-wrapper">
                <table class="quiz-history-table">
                    <thead>
                        <tr>
                            <th>Tên khóa học</th>
                            <th>Mã</th>
                            <th>Giảng viên</th>
                            <th>Học viên</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentCourses as $course)
                            <tr>
                                <td>{{ $course->name }}</td>
                                <td><span class="course-code">{{ $course->code }}</span></td>
                                <td>{{ $course->teacher->name }}</td>
                                <td>{{ $course->students_count }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
