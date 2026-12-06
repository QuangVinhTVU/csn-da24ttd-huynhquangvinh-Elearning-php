<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Classroom;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        if ($request->user()->isAdmin()) {
            return app(AdminController::class)->dashboard();
        }

        return $this->render($request, 'dashboard');
    }

    public function myCourses(Request $request): View
    {
        return $this->render($request, 'courses.index');
    }

    public function library(Request $request): View
    {
        $user = $request->user();

        $query = Classroom::query()
            ->with(['teacher', 'category'])
            ->withCount(['lessons', 'quizzes', 'students']);

        if ($user->isStudent()) {
            $query->withExists([
                'students as is_enrolled' => fn (Builder $subQuery) => $subQuery->where('nguoi_dung.id', $user->id),
                'pendingStudents as is_pending' => fn (Builder $subQuery) => $subQuery->where('nguoi_dung.id', $user->id),
            ]);
        }

        [$search, $category, $sort] = $this->applyFilters($query, $request);
        $classrooms = $query->paginate(9)->withQueryString();
        $totalCourses = Classroom::count();
        $categories = Category::orderBy('name')->get();

        return view('courses.library', compact('classrooms', 'categories', 'totalCourses', 'search', 'category', 'sort'));
    }

    /**
     * Áp dụng tìm kiếm, lọc danh mục và sắp xếp dùng chung cho các danh sách khóa học.
     *
     * @return array{0: string, 1: string, 2: string}
     */
    private function applyFilters(Builder|Relation $query, Request $request): array
    {
        $search = trim((string) $request->query('q', ''));

        if ($search !== '') {
            $query->where(function (Builder $subQuery) use ($search) {
                $subQuery->where('name', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%');
            });
        }

        $category = (string) $request->query('category', 'all');

        if ($category !== 'all') {
            $query->whereHas('category', fn (Builder $subQuery) => $subQuery->where('slug', $category));
        }

        $sort = (string) $request->query('sort', 'newest');

        if ($sort === 'name') {
            $query->orderBy('name');
        } elseif ($sort === 'popular') {
            $query->orderByDesc('students_count')->latest('khoa_hoc.created_at');
        } else {
            $query->latest('khoa_hoc.created_at');
        }

        return [$search, $category, $sort];
    }

    /**
     * Dựng dữ liệu dùng chung cho trang chủ và trang "Khóa học của tôi".
     */
    private function render(Request $request, string $view): View
    {
        $user = $request->user();

        $query = $user->isTeacher()
            ? $user->classroomsTaught()->with('category')
            : $user->classroomsJoined()->with(['teacher', 'category']);

        $query->withCount(['lessons', 'quizzes', 'students']);

        if ($user->isStudent()) {
            $query->with([
                'lessons' => fn (Builder|Relation $lessonQuery) => $lessonQuery
                    ->select(['id', 'classroom_id'])
                    ->with(['completedStudents' => fn (Builder|Relation $studentQuery) => $studentQuery
                        ->where('nguoi_dung.id', $user->id)]),
                'quizzes' => fn (Builder|Relation $quizQuery) => $quizQuery
                    ->with(['submissions' => fn (Builder|Relation $submissionQuery) => $submissionQuery
                        ->where('student_id', $user->id)]),
            ]);
        }

        [$search, $category, $sort] = $this->applyFilters($query, $request);

        $classrooms = $query->get();

        if ($user->isStudent()) {
            $classrooms->each(function (Classroom $classroom) {
                $totalLessons = $classroom->lessons->count();
                $completedLessons = $classroom->lessons
                    ->filter(fn ($lesson) => $lesson->completedStudents->isNotEmpty())
                    ->count();

                $totalQuizzes = $classroom->quizzes->count();
                $completedQuizzes = $classroom->quizzes
                    ->filter(fn ($quiz) => $quiz->submissions->isNotEmpty())
                    ->count();

                $totalItems = $totalLessons + $totalQuizzes;
                $completedItems = $completedLessons + $completedQuizzes;

                $classroom->setAttribute('completed_lessons', $completedLessons);
                $classroom->setAttribute('completed_quizzes', $completedQuizzes);
                $classroom->setAttribute(
                    'student_progress',
                    $totalItems > 0 ? (int) round($completedItems / $totalItems * 100) : 0
                );
            });
        }

        $stats = $user->isTeacher()
            ? [
                'classes' => $classrooms->count(),
                'students' => $classrooms->sum('students_count'),
                'lessons' => $classrooms->sum('lessons_count'),
                'quizzes' => $classrooms->sum('quizzes_count'),
            ]
            : [
                'classes' => $classrooms->count(),
                'lessons' => $classrooms->sum('lessons_count'),
                'completed_lessons' => $classrooms->sum('completed_lessons'),
                'quizzes' => $classrooms->sum('quizzes_count'),
                'completed' => $classrooms->sum('completed_quizzes'),
            ];

        $featuredClassrooms = $view === 'dashboard' && $user->isStudent()
            ? Classroom::query()
                ->with(['teacher', 'category'])
                ->withCount(['lessons', 'quizzes', 'students'])
                ->withExists([
                    'students as is_enrolled' => fn (Builder $subQuery) => $subQuery->where('nguoi_dung.id', $user->id),
                    'pendingStudents as is_pending' => fn (Builder $subQuery) => $subQuery->where('nguoi_dung.id', $user->id),
                ])
                ->latest('khoa_hoc.created_at')
                ->limit(6)
                ->get()
            : collect();

        $categories = Category::orderBy('name')->get();

        return view($view, compact('classrooms', 'featuredClassrooms', 'categories', 'stats', 'search', 'category', 'sort'));
    }
}
