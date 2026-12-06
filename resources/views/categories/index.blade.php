@extends('layouts.app')

@section('title', 'Quản lý danh mục')

@section('hero')
    <section class="courses-hero-banner">
        <div class="container">
            <div class="courses-hero-content">
                <h1><i class="fa-solid fa-tags"></i> Quản Lý Danh Mục Khóa Học</h1>
                <p>Thêm, chỉnh sửa và xoá các danh mục khóa học sử dụng trong toàn hệ thống.</p>
            </div>
        </div>
    </section>
@endsection

@section('content')
    <div class="action-panel">
        <h3><i class="fa-solid fa-plus text-primary"></i> Thêm danh mục mới</h3>
        <form method="POST" action="{{ route('categories.store') }}" class="action-form">
            @csrf
            <div class="form-group">
                <label for="category-name">Tên danh mục</label>
                <input type="text" id="category-name" name="name" value="{{ old('name') }}"
                       placeholder="Ví dụ: Trí tuệ nhân tạo" required>
            </div>
            <div class="form-group">
                <label for="category-icon">Biểu tượng</label>
                <select id="category-icon" name="icon">
                    @foreach (\App\Models\Category::ICON_OPTIONS as $iconClass => $label)
                        <option value="{{ $iconClass }}" @selected(old('icon') === $iconClass)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="category-gradient">Màu banner</label>
                <select id="category-gradient" name="gradient">
                    @foreach (\App\Models\Category::GRADIENT_OPTIONS as $gradientCss => $label)
                        <option value="{{ $gradientCss }}" @selected(old('gradient') === $gradientCss)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i> Thêm danh mục
            </button>
        </form>
    </div>

    <div class="content-block">
        <div class="section-title-row">
            <h3 class="content-block-title">
                <i class="fa-solid fa-layer-group text-primary"></i> Danh sách danh mục
            </h3>
            <span class="muted">{{ $categories->count() }} danh mục</span>
        </div>

        @if ($categories->isEmpty())
            <p class="muted mb-0">Chưa có danh mục nào. Hãy thêm danh mục đầu tiên ở biểu mẫu phía trên.</p>
        @else
            <div class="lesson-list">
                @foreach ($categories as $category)
                    <div class="lesson-item" style="flex-wrap: wrap; gap: 12px;">
                        <div class="lesson-left">
                            <div class="lesson-type-icon" style="background: {{ $category->gradient }}; color: #fff;">
                                <i class="{{ $category->icon }}"></i>
                            </div>
                            <div>
                                <div class="lesson-name">{{ $category->name }}</div>
                                <div class="muted" style="font-size: 12.5px;">
                                    Slug: <code>{{ $category->slug }}</code> &middot; {{ $category->classrooms_count }} khóa học
                                </div>
                            </div>
                        </div>

                        <div class="lesson-right" style="flex-wrap: wrap; gap: 8px;">
                            <form method="POST" action="{{ route('categories.update', $category) }}"
                                  style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                @csrf
                                @method('PUT')
                                <input type="text" name="name" value="{{ $category->name }}" required
                                       style="padding: 6px 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                                <select name="icon" style="padding: 6px 8px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                                    @foreach (\App\Models\Category::ICON_OPTIONS as $iconClass => $label)
                                        <option value="{{ $iconClass }}" @selected($category->icon === $iconClass)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <select name="gradient" style="padding: 6px 8px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                                    @foreach (\App\Models\Category::GRADIENT_OPTIONS as $gradientCss => $label)
                                        <option value="{{ $gradientCss }}" @selected($category->gradient === $gradientCss)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn-preview">
                                    <i class="fa-solid fa-floppy-disk"></i> Lưu
                                </button>
                            </form>

                            <form method="POST" action="{{ route('categories.destroy', $category) }}"
                                  onsubmit="return confirm('Xoá danh mục này? Các khóa học thuộc danh mục sẽ chuyển về Chưa phân loại.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-delete-item">
                                    <i class="fa-solid fa-trash-can"></i> Xoá
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
