@php($isTeacher = auth()->user()->isTeacher())
@php($isCollapsible = ! empty($collapsible))
@php($showCreateForm = ! $isCollapsible || $errors->hasAny(['name', 'category_id', 'description', 'outcomes', 'visibility', 'enrollment_password']))

<div class="action-panel" id="{{ $isTeacher ? 'create-class' : 'join-class' }}">
    @if ($isTeacher)
        <div class="flex-between" style="margin-bottom: {{ $showCreateForm ? '14px' : '0' }};">
            <h3 style="margin: 0;"><i class="fa-solid fa-plus text-primary"></i> Tạo khóa học mới</h3>
            @if ($isCollapsible)
                <button type="button" class="btn btn-primary btn-sm" id="btnToggleCreateCourse">
                    <i class="fa-solid {{ $showCreateForm ? 'fa-chevron-up' : 'fa-plus' }}"></i>
                    {{ $showCreateForm ? 'Ẩn biểu mẫu' : 'Tạo khóa học' }}
                </button>
            @endif
        </div>
        <div id="createCourseFormWrap" style="display: {{ $showCreateForm ? 'block' : 'none' }};">
        <form method="POST" action="{{ route('classrooms.store') }}" class="action-form">
            @csrf
            <div class="form-group">
                <label for="create-name">Tên khóa học</label>
                <input type="text" id="create-name" name="name" value="{{ old('name') }}"
                       placeholder="Ví dụ: Lập trình Web - Ca 1" required>
            </div>
            <div class="form-group">
                <label for="create-category">Danh mục</label>
                <select id="create-category" name="category_id">
                    <option value="">-- Chưa phân loại --</option>
                    @foreach ($categories as $categoryItem)
                        <option value="{{ $categoryItem->id }}" @selected((string) old('category_id') === (string) $categoryItem->id)>
                            {{ $categoryItem->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="create-description">Mô tả</label>
                <input type="text" id="create-description" name="description" value="{{ old('description') }}"
                       placeholder="Giới thiệu ngắn về khóa học">
            </div>
            <div class="form-group">
                <label for="create-outcomes">Chuẩn đầu ra (mỗi dòng 1 ý, không bắt buộc)</label>
                <input type="text" id="create-outcomes" name="outcomes" value="{{ old('outcomes') }}"
                       placeholder="Ví dụ: Nắm vững kiến thức nền tảng...">
            </div>
            <div class="form-group">
                <label for="create-visibility">Chế độ khóa học</label>
                <select id="create-visibility" name="visibility">
                    <option value="public" @selected(old('visibility', 'public') === 'public')>Công khai (tự ghi danh)</option>
                    <option value="private" @selected(old('visibility') === 'private')>Riêng tư (mật khẩu / duyệt)</option>
                </select>
            </div>
            <div class="form-group">
                <label for="create-enroll-password">Mật khẩu ghi danh (nếu riêng tư)</label>
                <input type="text" id="create-enroll-password" name="enrollment_password"
                       placeholder="Để trống nếu chỉ duyệt thủ công">
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i> Tạo khóa học
            </button>
        </form>
        </div>
    @else
        <h3><i class="fa-solid fa-user-plus text-primary"></i> Tham gia khóa học</h3>

        @if (session('join_status'))
            <div class="alert alert-info" style="margin: 12px 0;">
                <i class="fa-solid fa-circle-info"></i> {{ session('join_status') }}
            </div>
        @endif

        @if ($errors->hasAny(['code', 'enrollment_password']))
            <div class="alert alert-danger" style="margin: 12px 0;">
                <i class="fa-solid fa-triangle-exclamation"></i>
                {{ $errors->first('code') ?: $errors->first('enrollment_password') }}
            </div>
        @endif

        <form method="POST" action="{{ route('classrooms.join') }}" class="action-form">
            @csrf
            <div class="form-group">
                <label for="join-code">Mã khóa học do giảng viên cung cấp</label>
                <input type="text" id="join-code" name="code" value="{{ old('code') }}"
                       placeholder="Ví dụ: WEB001" maxlength="10" required>
            </div>
            <div class="form-group">
                <label for="join-password">Mật khẩu (nếu khóa học riêng tư)</label>
                <input type="password" id="join-password" name="enrollment_password"
                       placeholder="Để trống nếu công khai hoặc xin duyệt">
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-right-to-bracket"></i> Tham gia
            </button>
        </form>
        <p class="form-text mb-0 mt-1">Mã khóa học gồm 6 ký tự, được giảng viên chia sẻ khi tạo khóa học.</p>
    @endif
</div>
