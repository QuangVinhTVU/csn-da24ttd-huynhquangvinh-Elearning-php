<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Không có quyền truy cập - E-Learning Mini</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/custom.css') }}">
</head>
<body class="auth-body">
    <div class="auth-wrapper">
        <div class="auth-card" style="text-align: center;">
            <div class="auth-header" style="margin-bottom: 16px;">
                <a href="{{ url('/') }}" class="logo">
                    <i class="fa-solid fa-graduation-cap"></i>
                    <span>E-Learning</span>
                </a>
            </div>

            <div class="empty-state-icon" style="margin: 0 auto 18px;">
                <i class="fa-solid fa-lock"></i>
            </div>
            <h1 style="font-size: 36px; margin-bottom: 8px;">403</h1>
            <p class="muted" style="margin-bottom: 24px;">Bạn không có quyền truy cập trang này.</p>

            @auth
                <a class="btn btn-primary" href="{{ route('dashboard') }}">
                    <i class="fa-solid fa-house"></i> Về trang chủ
                </a>
            @else
                <a class="btn btn-primary" href="{{ route('login') }}">
                    <i class="fa-solid fa-right-to-bracket"></i> Đăng nhập
                </a>
            @endauth
        </div>
    </div>
</body>
</html>
