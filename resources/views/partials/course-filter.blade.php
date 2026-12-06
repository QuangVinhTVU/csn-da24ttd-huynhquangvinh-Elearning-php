<div class="course-filter-toolbar">
    <div class="filter-categories">
        <a href="{{ request()->fullUrlWithQuery(['category' => null, 'page' => null]) }}"
           class="filter-btn {{ $category === 'all' ? 'active' : '' }}">
            <i class="fa-solid fa-layer-group"></i> Tất cả
            @isset($totalCourses)
                ({{ $totalCourses }})
            @endisset
        </a>

        @foreach ($categories as $item)
            <a href="{{ request()->fullUrlWithQuery(['category' => $item->slug, 'page' => null]) }}"
               class="filter-btn {{ $category === $item->slug ? 'active' : '' }}">
                <i class="{{ $item->icon }}"></i> {{ $item->name }}
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ $actionRoute }}" class="filter-search-sort">
        @if ($category !== 'all')
            <input type="hidden" name="category" value="{{ $category }}">
        @endif

        <div class="course-search-box">
            <i class="fa-solid fa-magnifying-glass" style="color: #9ca3af; margin-right: 8px;"></i>
            <input type="text" name="q" value="{{ $search }}" placeholder="{{ $searchPlaceholder }}">
        </div>

        <select class="sort-select" name="sort" onchange="this.form.submit()">
            <option value="newest" @selected($sort === 'newest')>Mới nhất</option>
            <option value="popular" @selected($sort === 'popular')>Phổ biến nhất</option>
            <option value="name" @selected($sort === 'name')>Tên A - Z</option>
        </select>

        <button type="submit" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-magnifying-glass"></i> Tìm
        </button>
    </form>
</div>
