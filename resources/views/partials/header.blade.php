<header class="header">
    <div class="header-container">
        <a href="{{ route('dashboard') }}" class="logo">
            <i class="fa-solid fa-graduation-cap"></i>
            <span>E-Learning</span>
        </a>

        <form class="search-box" method="GET"
              action="{{ auth()->user()->isAdmin() ? route('admin.users.index') : (auth()->user()->isStudent() ? route('courses.library') : route('courses.index')) }}"
              role="search">
            <input type="text" name="q"
                   value="{{ request()->routeIs('courses.index', 'courses.library', 'admin.users.index') ? request('q') : '' }}"
                   placeholder="{{ auth()->user()->isAdmin() ? 'Tìm kiếm tài khoản...' : 'Tìm kiếm khóa học, bài giảng...' }}">
            <button type="submit" title="Tìm kiếm"><i class="fa-solid fa-magnifying-glass"></i></button>
        </form>

        <nav class="nav-menu">
            <a href="{{ route('dashboard') }}"
               class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="fa-solid fa-house"></i> Trang chủ
            </a>
            @if (auth()->user()->isAdmin())
                <a href="{{ route('admin.users.index') }}"
                   class="nav-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-users-gear"></i> Quản lý tài khoản
                </a>
                <a href="{{ route('admin.courses.index') }}"
                   class="nav-item {{ request()->routeIs('admin.courses.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-book-open"></i> Quản lý khóa học
                </a>
                <a href="{{ route('categories.index') }}"
                   class="nav-item {{ request()->routeIs('categories.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-tags"></i> Danh mục
                </a>
            @else
                @if (auth()->user()->isStudent())
                    <a href="{{ route('courses.library') }}"
                       class="nav-item {{ request()->routeIs('courses.library') ? 'active' : '' }}">
                        <i class="fa-solid fa-compass"></i> Thư viện khóa học
                    </a>
                @endif
                <a href="{{ route('courses.index') }}"
                   class="nav-item {{ request()->routeIs('courses.index') ? 'active' : '' }}">
                    <i class="fa-solid fa-book-open"></i>
                    {{ auth()->user()->isTeacher() ? 'Quản lý khóa học' : 'Khóa học của tôi' }}
                </a>
            @endif
        </nav>

        <div class="header-right">
            <div class="notification-dropdown">
                <button type="button" class="notification-btn" id="btnNotification"
                        data-dropdown="notiDropdown" title="Thông báo">
                    <i class="fa-solid fa-bell"></i>
                    @if ($unreadNotificationsCount > 0)
                        <span class="badge" id="notiBadge">{{ $unreadNotificationsCount }}</span>
                    @endif
                </button>

                <div class="dropdown-content noti-content" id="notiDropdown" data-read-url="{{ route('notifications.read') }}">
                    <div class="dropdown-header">
                        <h4>Thông báo mới</h4>
                        @if ($unreadNotificationsCount > 0)
                            <button type="button" class="view-all" id="btnMarkAllRead"
                                    style="border: none; background: transparent; cursor: pointer; padding: 0;">
                                Đã xem tất cả
                            </button>
                        @else
                            <span class="view-all" id="notiUnreadLabel">Đã xem tất cả</span>
                        @endif
                    </div>
                    <ul class="noti-list">
                        @forelse ($notifications as $notification)
                            <li class="noti-item {{ $notification['is_unread'] ? 'unread' : '' }}"
                                data-timestamp="{{ $notification['timestamp'] }}"
                                @if (! empty($notification['url'])) data-url="{{ $notification['url'] }}" style="cursor: pointer;" @endif>
                                <i class="{{ $notification['icon'] }}"></i>
                                <div>
                                    <p>{{ $notification['text'] }}</p>
                                    <small>{{ $notification['time'] }}</small>
                                </div>
                            </li>
                        @empty
                            <li class="noti-item">
                                <i class="fa-regular fa-bell text-muted"></i>
                                <div>
                                    <p>Chưa có thông báo mới.</p>
                                    <small>Hoạt động của khóa học sẽ hiển thị tại đây.</small>
                                </div>
                            </li>
                        @endforelse
                    </ul>
                </div>
            </div>

            <div class="user-profile-dropdown">
                <div class="user-info-btn" id="btnUserProfile" data-dropdown="profileDropdown">
                    <img src="{{ auth()->user()->avatarUrl(36) }}" alt="Avatar" class="avatar-img">
                    <div class="user-text">
                        <span class="user-name">{{ auth()->user()->name }}</span>
                        <span class="user-role">{{ auth()->user()->roleLabel() }}</span>
                    </div>
                    <i class="fa-solid fa-angle-down arrow-icon"></i>
                </div>

                <div class="dropdown-content profile-content" id="profileDropdown">
                    <div class="profile-header">
                        <img src="{{ auth()->user()->avatarUrl(44) }}" alt="Avatar">
                        <div>
                            <strong>{{ auth()->user()->name }}</strong>
                            <small>{{ auth()->user()->email }}</small>
                        </div>
                    </div>
                    <hr class="divider">
                    <ul class="profile-menu">
                        <li>
                            <a href="{{ route('profile.edit') }}">
                                <i class="fa-regular fa-user"></i> Hồ sơ cá nhân
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('profile.edit') }}#tab-security">
                                <i class="fa-solid fa-gear"></i> Đổi mật khẩu
                            </a>
                        </li>
                        <li>
                            <hr class="divider">
                        </li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="profile-menu-link">
                                    <i class="fa-solid fa-right-from-bracket"></i> Đăng xuất
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</header>
