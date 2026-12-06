<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Trang chủ') - E-Learning Mini</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/custom.css') }}">
    <script>
        if (sessionStorage.getItem('elearning_scroll:' + location.pathname) !== null) {
            document.documentElement.classList.add('restoring-scroll');
        }
    </script>
    @stack('styles')
</head>
<body>
    @include('partials.header')

    @yield('hero')

    <main class="app-main">
        <div class="container">
            @if (session('status'))
                <div class="alert alert-success">
                    <i class="fa-solid fa-circle-check"></i> {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger">
                    <strong><i class="fa-solid fa-triangle-exclamation"></i> Vui lòng kiểm tra lại:</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    @include('partials.footer')

    <div id="privateEnrollModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 2000; align-items: center; justify-content: center; padding: 16px;">
        <div style="background: #fff; border-radius: 12px; max-width: 420px; width: 100%; padding: 24px; box-shadow: 0 20px 45px rgba(0, 0, 0, 0.2);">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                <h3 style="margin: 0; font-size: 18px;"><i class="fa-solid fa-lock text-primary"></i> Ghi danh khóa học riêng tư</h3>
                <button type="button" id="btnCloseEnrollModal" style="border: none; background: transparent; font-size: 18px; cursor: pointer; color: #64748b;">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <p class="muted" id="enrollModalCourseName" style="margin-bottom: 14px;"></p>

            <form method="POST" id="privateEnrollForm" action="">
                @csrf
                <div class="form-group" id="enrollPasswordGroup">
                    <label for="enrollModalPassword">Mật khẩu ghi danh</label>
                    <input type="password" id="enrollModalPassword" name="enrollment_password" placeholder="Nhập mật khẩu để vào khóa học ngay...">
                </div>

                <div style="display: flex; gap: 8px; flex-wrap: wrap; justify-content: flex-end; margin-top: 16px;">
                    <button type="submit" id="btnRequestApproval" class="btn btn-outline btn-sm"
                            onclick="document.getElementById('enrollModalPassword').value = '';">
                        <i class="fa-solid fa-paper-plane"></i> Xin giảng viên duyệt
                    </button>
                    <button type="submit" id="btnSubmitEnrollPassword" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-key"></i> Xác nhận mật khẩu
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="{{ asset('js/app.js') }}"></script>
    @stack('scripts')
</body>
</html>
