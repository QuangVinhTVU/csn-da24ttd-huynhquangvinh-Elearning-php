@extends('layouts.auth')

@section('title', 'Đăng ký')
@section('wrapper-class', 'auth-register')

@section('content')
    <div class="auth-card">
        <div class="auth-header">
            <a href="{{ route('dashboard') }}" class="logo">
                <i class="fa-solid fa-graduation-cap"></i>
                <span>E-Learning</span>
            </a>
            <h2>Đăng Ký Tài Khoản</h2>
            <p>Tạo tài khoản học viên để bắt đầu học tập cùng E-Learning</p>
        </div>

        <form method="POST" action="{{ route('register') }}">
            @csrf

            <div class="form-group">
                <label for="name">Họ và tên <span class="required">*</span></label>
                <div class="input-box">
                    <i class="fa-regular fa-circle-user input-icon"></i>
                    <input type="text" id="name" name="name" value="{{ old('name') }}"
                           placeholder="Nhập họ và tên..." required autofocus>
                </div>
            </div>

            <div class="form-group">
                <label for="email">Email <span class="required">*</span></label>
                <div class="input-box">
                    <i class="fa-regular fa-envelope input-icon"></i>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                           placeholder="Nhập địa chỉ email..." required autocomplete="username">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="password">Mật khẩu <span class="required">*</span></label>
                    <div class="input-box">
                        <i class="fa-solid fa-lock input-icon"></i>
                        <input type="password" id="password" name="password"
                               placeholder="Tối thiểu 8 ký tự" required autocomplete="new-password">
                        <button type="button" class="toggle-password" title="Ẩn/Hiện mật khẩu">
                            <i class="fa-regular fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password_confirmation">Nhập lại mật khẩu <span class="required">*</span></label>
                    <div class="input-box">
                        <i class="fa-solid fa-shield-halved input-icon"></i>
                        <input type="password" id="password_confirmation" name="password_confirmation"
                               placeholder="Nhập lại mật khẩu" required autocomplete="new-password">
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-auth">
                <i class="fa-solid fa-user-plus"></i> Đăng Ký
            </button>
        </form>

        <div class="auth-footer">
            Đã có tài khoản? <a href="{{ route('login') }}">Đăng nhập</a>
        </div>
    </div>

    <div class="back-home">
        <a href="{{ route('dashboard') }}"><i class="fa-solid fa-arrow-left"></i> Quay lại Trang chủ</a>
    </div>
@endsection
