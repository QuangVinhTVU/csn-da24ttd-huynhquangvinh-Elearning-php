@extends('layouts.auth')

@section('title', 'Đăng nhập')

@section('content')
    <div class="auth-card">
        <div class="auth-header">
            <a href="{{ route('dashboard') }}" class="logo">
                <i class="fa-solid fa-graduation-cap"></i>
                <span>E-Learning</span>
            </a>
            <h2>Đăng Nhập</h2>
            <p>Chào mừng bạn quay trở lại với hệ thống học trực tuyến</p>
        </div>

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <div class="form-group">
                <label for="loginEmail">Email <span class="required">*</span></label>
                <div class="input-box">
                    <i class="fa-regular fa-envelope input-icon"></i>
                    <input type="email" id="loginEmail" name="email" value="{{ old('email') }}"
                           placeholder="Ví dụ: sv@example.com hoặc gv@example.com"
                           required autofocus autocomplete="username">
                </div>
            </div>

            <div class="form-group">
                <label for="loginPassword">Mật khẩu <span class="required">*</span></label>
                <div class="input-box">
                    <i class="fa-solid fa-lock input-icon"></i>
                    <input type="password" id="loginPassword" name="password"
                           placeholder="Nhập mật khẩu..." required autocomplete="current-password">
                    <button type="button" class="toggle-password" title="Ẩn/Hiện mật khẩu">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>
            </div>

            <div class="form-options">
                <label class="remember-me">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                    <span>Ghi nhớ đăng nhập</span>
                </label>
            </div>

            <button type="submit" class="btn-auth">
                <i class="fa-solid fa-right-to-bracket"></i> Đăng Nhập
            </button>
        </form>

        <div class="auth-footer">
            Chưa có tài khoản? <a href="{{ route('register') }}">Đăng ký ngay</a>
        </div>
    </div>

    <div class="back-home">
        <a href="{{ route('dashboard') }}"><i class="fa-solid fa-arrow-left"></i> Quay lại Trang chủ</a>
    </div>
@endsection
