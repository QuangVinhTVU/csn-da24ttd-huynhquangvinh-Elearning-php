<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::withCount('classrooms')
            ->orderBy('name')
            ->get();

        return view('categories.index', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $data['slug'] = $this->uniqueSlug($data['name']);

        Category::create($data);

        return redirect()->route('categories.index')
            ->with('status', 'Đã thêm danh mục mới.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $this->validatedData($request, $category);
        $data['slug'] = $this->uniqueSlug($data['name'], $category->id);

        $category->update($data);

        return redirect()->route('categories.index')
            ->with('status', 'Đã cập nhật danh mục.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $category->delete();

        return redirect()->route('categories.index')
            ->with('status', 'Đã xoá danh mục.');
    }

    /**
     * @return array{name: string, icon: string, gradient: string}
     */
    private function validatedData(Request $request, ?Category $category = null): array
    {
        $uniqueName = Rule::unique('danh_muc', 'name');
        if ($category) {
            $uniqueName->ignore($category->id);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', $uniqueName],
            'icon' => ['nullable', 'string', Rule::in(array_keys(Category::ICON_OPTIONS))],
            'gradient' => ['nullable', 'string', Rule::in(array_keys(Category::GRADIENT_OPTIONS))],
        ], [
            'name.required' => 'Vui lòng nhập tên danh mục.',
            'name.unique' => 'Tên danh mục này đã tồn tại.',
            'name.max' => 'Tên danh mục không được vượt quá 100 ký tự.',
            'icon.in' => 'Biểu tượng không hợp lệ.',
            'gradient.in' => 'Màu banner không hợp lệ.',
        ]);

        return [
            'name' => trim($data['name']),
            'icon' => $data['icon'] ?? 'fa-solid fa-book-open',
            'gradient' => $data['gradient'] ?? 'linear-gradient(135deg, #1e3c72, #2a5298)',
        ];
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'danh-muc';
        $slug = $base;
        $suffix = 2;

        while (
            Category::where('slug', $slug)
                ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
