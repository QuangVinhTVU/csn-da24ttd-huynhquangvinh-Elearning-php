@extends('layouts.app')

@section('title', 'Quản lý tài khoản')

@section('hero')
    <section class="courses-hero-banner">
        <div class="container">
            <div class="courses-hero-content">
                <h1><i class="fa-solid fa-users-gear"></i> Quản Lý Tài Khoản</h1>
                <p>Tạo mới, chỉnh sửa và xoá tài khoản Giảng viên và Học viên.</p>
            </div>
        </div>
    </section>
@endsection

@section('content')
    <div class="action-panel">
        <h3><i class="fa-solid fa-user-plus text-primary"></i> Tạo tài khoản mới (Giảng viên / Học viên)</h3>
        <form method="POST" action="{{ route('admin.users.store') }}" class="action-form">
            @csrf
            <div class="form-group">
                <label for="new-user-role">Vai trò</label>
                <select id="new-user-role" name="role" required>
                    <option value="teacher" @selected(old('role') === 'teacher')>Giảng viên</option>
                    <option value="student" @selected(old('role', 'student') === 'student')>Học viên</option>
                </select>
            </div>
            <div class="form-group">
                <label for="new-user-name">Họ và tên</label>
                <input type="text" id="new-user-name" name="name" value="{{ old('name') }}" required>
            </div>
            <div class="form-group">
                <label for="new-user-email">Email</label>
                <input type="email" id="new-user-email" name="email" value="{{ old('email') }}" required>
            </div>
            <div class="form-group">
                <label for="new-user-password">Mật khẩu (tối thiểu 8 ký tự)</label>
                <input type="password" id="new-user-password" name="password" required>
            </div>
            <div class="form-group">
                <label for="new-user-faculty">Khoa / Đơn vị</label>
                <input type="text" id="new-user-faculty" name="faculty" value="{{ old('faculty') }}" placeholder="Khoa CNTT">
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i> Tạo tài khoản
            </button>
        </form>
    </div>

    <div class="course-filter-toolbar">
        <div class="filter-categories">
            <a href="{{ route('admin.users.index') }}" class="filter-btn {{ $role === 'all' ? 'active' : '' }}">Tất cả</a>
            <a href="{{ route('admin.users.index', ['role' => 'teacher']) }}" class="filter-btn {{ $role === 'teacher' ? 'active' : '' }}">Giảng viên</a>
            <a href="{{ route('admin.users.index', ['role' => 'student']) }}" class="filter-btn {{ $role === 'student' ? 'active' : '' }}">Học viên</a>
            <a href="{{ route('admin.users.index', ['role' => 'admin']) }}" class="filter-btn {{ $role === 'admin' ? 'active' : '' }}">Quản trị viên</a>
        </div>

        <form method="GET" action="{{ route('admin.users.index') }}" class="filter-search-sort">
            @if ($role !== 'all')
                <input type="hidden" name="role" value="{{ $role }}">
            @endif
            <div class="course-search-box">
                <i class="fa-solid fa-magnifying-glass" style="color: #9ca3af; margin-right: 8px;"></i>
                <input type="text" name="q" value="{{ $search }}" placeholder="Tìm tên, email, khoa...">
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Tìm</button>
        </form>
    </div>

    <div class="content-block">
        <div class="section-title-row">
            <h3 class="content-block-title"><i class="fa-solid fa-address-book text-primary"></i> Danh sách tài khoản</h3>
            <span class="muted">{{ $users->count() }} tài khoản</span>
        </div>

        <div class="lesson-list">
            @foreach ($users as $item)
                <div class="lesson-item" style="flex-wrap: wrap; gap: 12px;">
                    <div class="lesson-left">
                        <img src="{{ $item->avatarUrl(40) }}" alt="{{ $item->name }}" class="avatar-img">
                        <div>
                            <div class="lesson-name">
                                {{ $item->name }}
                                <span class="status-badge {{ $item->isAdmin() ? 'status-warn' : ($item->isTeacher() ? 'status-done' : 'status-todo') }}">
                                    {{ $item->roleLabel() }} ({{ $item->userCode() }})
                                </span>
                            </div>
                            <div class="muted" style="font-size: 12.5px;">
                                {{ $item->email }}
                                @if ($item->faculty) &middot; {{ $item->faculty }} @endif
                                @if ($item->isTeacher()) &middot; {{ $item->classrooms_taught_count }} khóa dạy @endif
                                @if ($item->isStudent()) &middot; {{ $item->classrooms_joined_count }} khóa học @endif
                            </div>
                        </div>
                    </div>

                    <div class="lesson-right" style="flex-wrap: wrap; gap: 8px;">
                        <details>
                            <summary class="btn-preview" style="cursor: pointer; list-style: none;">
                                <i class="fa-solid fa-pen-to-square"></i> Sửa
                            </summary>
                            <form method="POST" action="{{ route('admin.users.update', $item) }}" class="teacher-inline-form mt-1">
                                @csrf
                                @method('PUT')
                                <div class="teacher-form-grid">
                                    <div class="teacher-form-field">
                                        <label>Họ tên</label>
                                        <input type="text" name="name" value="{{ $item->name }}" required>
                                    </div>
                                    <div class="teacher-form-field">
                                        <label>Email</label>
                                        <input type="email" name="email" value="{{ $item->email }}" required>
                                    </div>
                                    <div class="teacher-form-field">
                                        <label>Vai trò</label>
                                        <select name="role" required>
                                            <option value="teacher" @selected($item->role === 'teacher')>Giảng viên</option>
                                            <option value="student" @selected($item->role === 'student')>Học viên</option>
                                            <option value="admin" @selected($item->role === 'admin')>Quản trị viên</option>
                                        </select>
                                    </div>
                                    <div class="teacher-form-field">
                                        <label>Khoa</label>
                                        <input type="text" name="faculty" value="{{ $item->faculty }}">
                                    </div>
                                    <div class="teacher-form-field">
                                        <label>Mật khẩu mới (nếu đổi)</label>
                                        <input type="password" name="password" placeholder="Để trống nếu giữ nguyên">
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm mt-1">
                                    <i class="fa-solid fa-floppy-disk"></i> Lưu
                                </button>
                            </form>
                        </details>

                        @if ($item->id !== auth()->id())
                            <form method="POST" action="{{ route('admin.users.destroy', $item) }}"
                                  onsubmit="return confirm('Xoá tài khoản {{ $item->name }}?');">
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
@endsection
