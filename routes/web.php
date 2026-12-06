<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\QuizController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/my-courses', [DashboardController::class, 'myCourses'])->name('courses.index');
    Route::get('/courses/library', [DashboardController::class, 'library'])->name('courses.library');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::post('/notifications/read', [ProfileController::class, 'markNotificationsRead'])->name('notifications.read');

    // Dùng chung cho cả giảng viên và học viên (đã kiểm tra quyền trong controller)
    Route::get('/classes/{classroom}', [ClassroomController::class, 'show'])->name('classrooms.show');
    Route::get('/lessons/{lesson}', [LessonController::class, 'show'])->name('lessons.show');
    Route::get('/lessons/{lesson}/video', [LessonController::class, 'streamVideo'])->name('lessons.video');
    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
    Route::get('/quizzes/{quiz}', [QuizController::class, 'show'])->name('quizzes.show');

    // Quản trị viên
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [AdminController::class, 'users'])->name('users.index');
        Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
        Route::put('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
        Route::delete('/users/{user}', [AdminController::class, 'destroyUser'])->name('users.destroy');

        Route::get('/courses', [AdminController::class, 'courses'])->name('courses.index');
        Route::post('/courses', [AdminController::class, 'storeCourse'])->name('courses.store');
        Route::patch('/courses/{classroom}/teacher', [AdminController::class, 'assignTeacher'])->name('courses.teacher');
        Route::post('/courses/{classroom}/students', [AdminController::class, 'assignStudent'])->name('courses.students.assign');
        Route::delete('/courses/{classroom}/students/{student}', [AdminController::class, 'removeStudentFromCourse'])->name('courses.students.remove');
        Route::delete('/courses/{classroom}', [AdminController::class, 'destroyCourse'])->name('courses.destroy');
    });

    Route::middleware('role:admin')->group(function () {
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
    });

    // Giảng viên
    Route::middleware('role:teacher')->group(function () {
        Route::post('/classes', [ClassroomController::class, 'store'])->name('classrooms.store');
        Route::put('/classes/{classroom}', [ClassroomController::class, 'update'])->name('classrooms.update');
        Route::delete('/classes/{classroom}', [ClassroomController::class, 'destroy'])->name('classrooms.destroy');
        Route::patch('/classes/{classroom}/students/{student}/approve', [ClassroomController::class, 'approveStudent'])->name('classrooms.students.approve');
        Route::delete('/classes/{classroom}/students/{student}/reject', [ClassroomController::class, 'rejectStudent'])->name('classrooms.students.reject');
        Route::delete('/classes/{classroom}/students/{student}', [ClassroomController::class, 'removeStudent'])->name('classrooms.students.remove');

        Route::post('/classes/{classroom}/lessons', [LessonController::class, 'store'])->name('lessons.store');
        Route::delete('/lessons/{lesson}', [LessonController::class, 'destroy'])->name('lessons.destroy');

        Route::post('/classes/{classroom}/documents', [DocumentController::class, 'storeForClassroom'])->name('classrooms.documents.store');
        Route::post('/lessons/{lesson}/documents', [DocumentController::class, 'store'])->name('documents.store');
        Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');

        Route::post('/classes/{classroom}/quizzes', [QuizController::class, 'store'])->name('quizzes.store');
        Route::patch('/quizzes/{quiz}/toggle', [QuizController::class, 'toggle'])->name('quizzes.toggle');
        Route::delete('/quizzes/{quiz}', [QuizController::class, 'destroy'])->name('quizzes.destroy');

        Route::post('/quizzes/{quiz}/questions', [QuestionController::class, 'store'])->name('questions.store');
        Route::delete('/questions/{question}', [QuestionController::class, 'destroy'])->name('questions.destroy');
    });

    // Học viên
    Route::middleware('role:student')->group(function () {
        Route::post('/classes/join', [ClassroomController::class, 'join'])->name('classrooms.join');
        Route::post('/classes/{classroom}/enroll', [ClassroomController::class, 'enroll'])->name('classrooms.enroll');
        Route::post('/lessons/{lesson}/complete', [LessonController::class, 'complete'])->name('lessons.complete');
        Route::get('/quizzes/{quiz}/take', [QuizController::class, 'take'])->name('quizzes.take');
        Route::post('/quizzes/{quiz}/submit', [QuizController::class, 'submit'])->name('quizzes.submit');
        Route::get('/quizzes/{quiz}/result', [QuizController::class, 'result'])->name('quizzes.result');
    });
});
