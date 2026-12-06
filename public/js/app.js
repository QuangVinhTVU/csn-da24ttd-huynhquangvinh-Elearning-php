/* ==========================================================================
   JAVASCRIPT DÙNG CHUNG CHO GIAO DIỆN E-LEARNING MINI (BẢN LARAVEL)
   - Bật/tắt dropdown thông báo & hồ sơ
   - Ẩn/hiện mật khẩu
   - Chuyển tab hồ sơ cá nhân
   - Chọn vai trò / điền nhanh tài khoản demo ở trang đăng nhập
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
    // 1. Dropdown thông báo & hồ sơ
    document.querySelectorAll('[data-dropdown]').forEach(function (button) {
        button.addEventListener('click', function (event) {
            event.stopPropagation();

            var target = document.getElementById(button.getAttribute('data-dropdown'));
            if (!target) {
                return;
            }

            document.querySelectorAll('.dropdown-content.show').forEach(function (item) {
                if (item !== target) {
                    item.classList.remove('show');
                }
            });

            target.classList.toggle('show');
        });
    });

    var notiDropdown = document.getElementById('notiDropdown');
    var notiReadUrl = notiDropdown ? notiDropdown.getAttribute('data-read-url') : null;
    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

    function sendNotificationsRead(readUntil) {
        if (!notiReadUrl || !csrfToken) {
            return;
        }

        fetch(notiReadUrl, {
            method: 'POST',
            keepalive: true,
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(readUntil ? { read_until: readUntil } : {})
        });
    }

    var btnMarkAllRead = document.getElementById('btnMarkAllRead');
    if (btnMarkAllRead) {
        btnMarkAllRead.addEventListener('click', function (event) {
            event.stopPropagation();
            sendNotificationsRead(null);

            var badge = document.getElementById('notiBadge');
            if (badge) {
                badge.remove();
            }

            document.querySelectorAll('.noti-item.unread').forEach(function (item) {
                item.classList.remove('unread');
            });

            btnMarkAllRead.disabled = true;
            btnMarkAllRead.style.cursor = 'default';
            btnMarkAllRead.style.color = '#64748b';
        });
    }

    document.querySelectorAll('.noti-item').forEach(function (item) {
        item.addEventListener('click', function () {
            if (item.classList.contains('unread')) {
                var ts = parseInt(item.getAttribute('data-timestamp') || '0', 10);
                sendNotificationsRead(ts > 0 ? ts : null);
                item.classList.remove('unread');
            }

            var url = item.getAttribute('data-url');
            if (url) {
                window.location.href = url;
            }
        });
    });

    document.addEventListener('click', function () {
        document.querySelectorAll('.dropdown-content.show').forEach(function (item) {
            item.classList.remove('show');
        });
    });

    // 2. Ẩn / hiện mật khẩu
    document.querySelectorAll('.toggle-password').forEach(function (button) {
        button.addEventListener('click', function () {
            var box = button.closest('.input-box');
            var input = box ? box.querySelector('input') : null;

            if (!input) {
                return;
            }

            var isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';

            var icon = button.querySelector('i');
            if (icon) {
                icon.classList.toggle('fa-eye', !isHidden);
                icon.classList.toggle('fa-eye-slash', isHidden);
            }
        });
    });

    // 3. Tab hồ sơ cá nhân
    var panes = document.querySelectorAll('.profile-tab-pane');

    function activateTab(id) {
        if (!document.getElementById(id)) {
            return;
        }

        panes.forEach(function (pane) {
            pane.classList.toggle('active', pane.id === id);
        });

        document.querySelectorAll('.profile-nav-link[data-target]').forEach(function (link) {
            link.classList.toggle('active', link.getAttribute('data-target') === id);
        });
    }

    document.querySelectorAll('.profile-nav-link[data-target]').forEach(function (link) {
        link.addEventListener('click', function () {
            var id = link.getAttribute('data-target');
            activateTab(id);
            history.replaceState(null, '', '#' + id);
        });
    });

    if (window.location.hash) {
        activateTab(window.location.hash.substring(1));
    }

    // 4. Chọn vai trò (đăng ký) và điền nhanh tài khoản demo (đăng nhập)
    document.querySelectorAll('.role-tab-btn').forEach(function (button) {
        button.addEventListener('click', function () {
            var group = button.closest('.role-tabs');

            if (group) {
                group.querySelectorAll('.role-tab-btn').forEach(function (item) {
                    item.classList.remove('active');
                });
            }

            button.classList.add('active');

            var roleTarget = button.getAttribute('data-role-target');
            if (roleTarget) {
                var input = document.getElementById(roleTarget);
                if (input) {
                    input.value = button.getAttribute('data-role-value') || '';
                }
            }
        });
    });

    // 5. Modal ghi danh khóa học riêng tư
    var enrollModal = document.getElementById('privateEnrollModal');
    var enrollForm = document.getElementById('privateEnrollForm');
    var enrollCourseName = document.getElementById('enrollModalCourseName');
    var enrollPasswordGroup = document.getElementById('enrollPasswordGroup');
    var enrollPasswordInput = document.getElementById('enrollModalPassword');
    var btnSubmitPassword = document.getElementById('btnSubmitEnrollPassword');
    var btnCloseEnrollModal = document.getElementById('btnCloseEnrollModal');

    if (enrollModal && enrollForm) {
        document.querySelectorAll('.btn-open-enroll-modal').forEach(function (button) {
            button.addEventListener('click', function () {
                var hasPassword = button.getAttribute('data-has-password') === '1';
                enrollForm.action = button.getAttribute('data-enroll-url') || '';
                enrollCourseName.textContent = button.getAttribute('data-course-name') || '';

                if (enrollPasswordInput) {
                    enrollPasswordInput.value = '';
                }

                if (enrollPasswordGroup) {
                    enrollPasswordGroup.style.display = hasPassword ? 'block' : 'none';
                }

                if (btnSubmitPassword) {
                    btnSubmitPassword.style.display = hasPassword ? 'inline-flex' : 'none';
                }

                enrollModal.style.display = 'flex';
                if (hasPassword && enrollPasswordInput) {
                    enrollPasswordInput.focus();
                }
            });
        });

        if (btnCloseEnrollModal) {
            btnCloseEnrollModal.addEventListener('click', function () {
                enrollModal.style.display = 'none';
            });
        }

        enrollModal.addEventListener('click', function (event) {
            if (event.target === enrollModal) {
                enrollModal.style.display = 'none';
            }
        });
    }

    // 6. Giữ nguyên vị trí cuộn trang cho mọi thao tác lọc, tìm kiếm, sắp xếp và form trên cùng trang
    var scrollKey = 'elearning_scroll:' + window.location.pathname;
    var savedScroll = sessionStorage.getItem(scrollKey);
    if (savedScroll !== null) {
        sessionStorage.removeItem(scrollKey);
        var y = parseInt(savedScroll, 10);
        if (!isNaN(y)) {
            window.scrollTo({ top: y, behavior: 'instant' });
        }
    }
    document.documentElement.classList.remove('restoring-scroll');

    function saveScrollPosition() {
        sessionStorage.setItem(scrollKey, String(window.scrollY));
    }

    document.addEventListener('click', function (event) {
        if (event.target.closest('.filter-btn, .page-btn')) {
            saveScrollPosition();
        }
    });

    document.addEventListener('change', function (event) {
        if (event.target.closest('.sort-select')) {
            saveScrollPosition();
        }
    });

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (form && form.action && !form.action.endsWith('/logout')) {
            saveScrollPosition();
        }
    });

    // 7. Ẩn / hiện biểu mẫu tạo khóa học ở trang Quản lý khóa học
    var toggleCreateBtn = document.getElementById('btnToggleCreateCourse');
    var createFormWrap = document.getElementById('createCourseFormWrap');

    if (toggleCreateBtn && createFormWrap) {
        toggleCreateBtn.addEventListener('click', function () {
            var isHidden = createFormWrap.style.display === 'none';
            createFormWrap.style.display = isHidden ? 'block' : 'none';
            toggleCreateBtn.innerHTML = isHidden
                ? '<i class="fa-solid fa-chevron-up"></i> Ẩn biểu mẫu'
                : '<i class="fa-solid fa-plus"></i> Tạo khóa học';

            var header = toggleCreateBtn.parentElement;
            if (header) {
                header.style.marginBottom = isHidden ? '14px' : '0';
            }
        });
    }
});
