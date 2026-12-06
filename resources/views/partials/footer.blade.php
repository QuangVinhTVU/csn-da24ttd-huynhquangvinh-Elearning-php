<footer class="footer">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-col">
                <div class="logo footer-logo">
                    <i class="fa-solid fa-graduation-cap"></i>
                    <span>E-Learning</span>
                </div>
                <p class="project-info">
                    Đồ án Cơ sở ngành: <strong>Nền tảng Học trực tuyến<br>(E-Learning) thu nhỏ</strong>.
                </p>
                <p>
                    <i class="fa-solid fa-user-graduate"></i> Sinh viên: <strong>Huỳnh Quang Vinh</strong><br>
                    <i class="fa-solid fa-chalkboard-user"></i> GVHD: <strong>ThS. Trần Văn Nam</strong>
                </p>
            </div>

            <div class="footer-col">
                <h4>Liên kết nhanh</h4>
                <ul>
                    <li><a href="{{ route('dashboard') }}">&bull; Trang chủ</a></li>
                    @if (auth()->user()->isAdmin())
                        <li><a href="{{ route('admin.users.index') }}">&bull; Quản lý tài khoản</a></li>
                        <li><a href="{{ route('admin.courses.index') }}">&bull; Quản lý khóa học</a></li>
                        <li><a href="{{ route('categories.index') }}">&bull; Quản lý danh mục</a></li>
                    @else
                        @if (auth()->user()->isStudent())
                            <li><a href="{{ route('courses.library') }}">&bull; Thư viện khóa học</a></li>
                        @endif
                        <li><a href="{{ route('courses.index') }}">&bull; {{ auth()->user()->isTeacher() ? 'Quản lý khóa học' : 'Khóa học của tôi' }}</a></li>
                    @endif
                    <li><a href="{{ route('profile.edit') }}">&bull; Hồ sơ cá nhân</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4>Thông tin liên hệ</h4>
                <p><i class="fa-solid fa-envelope"></i> Email: huynhquangvjnh84@gmail.com</p>
                <p><i class="fa-solid fa-phone"></i> Điện thoại: 0348.863.194</p>
                <p><i class="fa-solid fa-location-dot"></i> Khoa Công nghệ Thông tin</p>
            </div>
        </div>
    </div>
</footer>
