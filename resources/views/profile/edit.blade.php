@extends('layouts.app')

@section('title', 'Hồ sơ cá nhân')

@php($securityActive = $errors->has('current_password') || $errors->has('password') || $errors->has('password_confirmation'))

@section('content')
    <div class="profile-layout">
        <aside class="profile-sidebar">
            <div class="profile-avatar-wrap">
                <img src="{{ $user->avatarUrl(150) }}" alt="Avatar lớn" class="profile-avatar-img">
            </div>

            <div class="profile-user-details">
                <h3>{{ $user->name }}</h3>
                <div class="user-code">Mã người dùng: <strong>{{ $user->userCode() }}</strong></div>
                <span class="role-badge-pill">
                    <i class="fa-solid {{ $user->isTeacher() ? 'fa-chalkboard-user' : 'fa-user-graduate' }}"></i>
                    {{ $user->roleLabel() }}
                </span>
            </div>

            <div class="profile-stats-grid">
                <div class="stat-item">
                    <h4>{{ $stats['classes'] }}</h4>
                    <span>Khóa học</span>
                </div>
                @if ($user->isTeacher())
                    <div class="stat-item">
                        <h4>{{ $stats['students'] }}</h4>
                        <span>Học viên</span>
                    </div>
                    <div class="stat-item">
                        <h4>{{ $stats['lessons'] }}</h4>
                        <span>Bài học</span>
                    </div>
                @else
                    <div class="stat-item">
                        <h4>{{ $stats['lessons'] }}</h4>
                        <span>Bài học</span>
                    </div>
                    <div class="stat-item">
                        <h4>{{ $stats['quizzes'] }}</h4>
                        <span>Đã làm</span>
                    </div>
                @endif
            </div>

            <nav class="profile-nav-menu">
                <button type="button" class="profile-nav-link {{ $securityActive ? '' : 'active' }}" data-target="tab-info">
                    <i class="fa-regular fa-user"></i> Thông tin cá nhân
                </button>
                <button type="button" class="profile-nav-link {{ $securityActive ? 'active' : '' }}" data-target="tab-security">
                    <i class="fa-solid fa-key"></i> Đổi mật khẩu
                </button>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="profile-nav-link logout-btn">
                        <i class="fa-solid fa-right-from-bracket"></i> Đăng xuất
                    </button>
                </form>
            </nav>
        </aside>

        <section class="profile-main-area">
            <div class="profile-tab-pane {{ $securityActive ? '' : 'active' }}" id="tab-info">
                <div class="tab-pane-header">
                    <h2><i class="fa-regular fa-id-card text-primary"></i> Thông tin cá nhân</h2>
                    <p>Quản lý và cập nhật thông tin tài khoản người dùng trong hệ thống E-Learning</p>
                </div>

                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    @method('PUT')

                    <div class="form-group">
                        <label for="profileRoleInput">Vai trò hệ thống</label>
                        <div class="input-box">
                            <i class="fa-solid fa-shield-halved input-icon"></i>
                            <input type="text" id="profileRoleInput" value="{{ $user->roleLabel() }}" readonly
                                   title="Vai trò được quản lý bởi quản trị viên">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="profileUserCode">Mã người dùng</label>
                            <div class="input-box">
                                <i class="fa-solid fa-hashtag input-icon"></i>
                                <input type="text" id="profileUserCode" value="{{ $user->userCode() }}" readonly>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="profileFullname">Họ và tên <span class="required">*</span></label>
                            <div class="input-box">
                                <i class="fa-regular fa-circle-user input-icon"></i>
                                <input type="text" id="profileFullname" name="name"
                                       value="{{ old('name', $user->name) }}" required>
                            </div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="profileEmail">Địa chỉ Email <span class="required">*</span></label>
                            <div class="input-box">
                                <i class="fa-regular fa-envelope input-icon"></i>
                                <input type="email" id="profileEmail" name="email"
                                       value="{{ old('email', $user->email) }}" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="profilePhone">Số điện thoại liên hệ</label>
                            <div class="input-box">
                                <i class="fa-solid fa-phone input-icon"></i>
                                <input type="tel" id="profilePhone" name="phone"
                                       value="{{ old('phone', $user->phone) }}" placeholder="Ví dụ: 0348.863.194">
                            </div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="profileDob">Ngày sinh</label>
                            <div class="input-box">
                                <i class="fa-regular fa-calendar input-icon"></i>
                                <input type="date" id="profileDob" name="date_of_birth"
                                       value="{{ old('date_of_birth', optional($user->date_of_birth)->format('Y-m-d')) }}">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="profileGender">Giới tính</label>
                            <div class="input-box">
                                <i class="fa-solid fa-venus-mars input-icon"></i>
                                <select id="profileGender" name="gender">
                                    <option value="">-- Chọn giới tính --</option>
                                    <option value="Nam" @selected(old('gender', $user->gender) === 'Nam')>Nam</option>
                                    <option value="Nữ" @selected(old('gender', $user->gender) === 'Nữ')>Nữ</option>
                                    <option value="Khác" @selected(old('gender', $user->gender) === 'Khác')>Khác</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="profileFaculty">Khoa / Đơn vị</label>
                        <div class="input-box">
                            <i class="fa-solid fa-building-columns input-icon"></i>
                            <input type="text" id="profileFaculty"
                                   @if ($user->isAdmin()) name="faculty" @endif
                                   value="{{ old('faculty', $user->faculty) }}"
                                   placeholder="Ví dụ: Khoa Công nghệ Thông tin"
                                   @unless ($user->isAdmin()) readonly title="Khoa / Đơn vị được quản lý bởi Quản trị viên" @endunless>
                        </div>
                    </div>

                    <div style="margin-top: 24px;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-floppy-disk"></i> Lưu thay đổi
                        </button>
                    </div>
                </form>
            </div>

            <div class="profile-tab-pane {{ $securityActive ? 'active' : '' }}" id="tab-security">
                <div class="tab-pane-header">
                    <h2><i class="fa-solid fa-key text-primary"></i> Đổi mật khẩu tài khoản</h2>
                    <p>Để bảo mật tài khoản, vui lòng đặt mật khẩu có ít nhất 8 ký tự</p>
                </div>

                <form method="POST" action="{{ route('profile.password') }}" style="max-width: 480px;">
                    @csrf
                    @method('PUT')

                    <div class="form-group">
                        <label for="currentPassword">Mật khẩu hiện tại <span class="required">*</span></label>
                        <div class="input-box">
                            <i class="fa-solid fa-lock input-icon"></i>
                            <input type="password" id="currentPassword" name="current_password"
                                   placeholder="Nhập mật khẩu đang dùng" required autocomplete="current-password">
                            <button type="button" class="toggle-password" title="Ẩn/Hiện mật khẩu">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="newPassword">Mật khẩu mới <span class="required">*</span></label>
                        <div class="input-box">
                            <i class="fa-solid fa-key input-icon"></i>
                            <input type="password" id="newPassword" name="password"
                                   placeholder="Tối thiểu 8 ký tự" required autocomplete="new-password">
                            <button type="button" class="toggle-password" title="Ẩn/Hiện mật khẩu">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                        <span class="form-text">Mẹo: Nên kết hợp chữ hoa, chữ thường và số để mật khẩu mạnh hơn.</span>
                    </div>

                    <div class="form-group">
                        <label for="confirmNewPassword">Xác nhận mật khẩu mới <span class="required">*</span></label>
                        <div class="input-box">
                            <i class="fa-solid fa-shield-halved input-icon"></i>
                            <input type="password" id="confirmNewPassword" name="password_confirmation"
                                   placeholder="Nhập lại mật khẩu mới" required autocomplete="new-password">
                        </div>
                    </div>

                    <div style="margin-top: 24px;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-circle-check"></i> Cập nhật mật khẩu
                        </button>
                    </div>
                </form>
            </div>
        </section>
    </div>
@endsection
