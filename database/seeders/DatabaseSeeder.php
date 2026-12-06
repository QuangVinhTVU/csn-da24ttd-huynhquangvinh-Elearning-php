<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Classroom;
use App\Models\Lesson;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Tạo dữ liệu mẫu để thử nghiệm nhanh.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Quản trị viên',
                'password' => '12345678',
                'role' => User::ROLE_ADMIN,
                'faculty' => 'Phòng Đào tạo',
            ],
        );

        $teacher = User::firstOrCreate(
            ['email' => 'gv@example.com'],
            [
                'name' => 'Nguyễn Văn A',
                'password' => '12345678',
                'role' => User::ROLE_TEACHER,
                'faculty' => 'Khoa Công nghệ Thông tin',
            ],
        );

        $student = User::firstOrCreate(
            ['email' => 'sv@example.com'],
            [
                'name' => 'Trần Thị B',
                'password' => '12345678',
                'role' => User::ROLE_STUDENT,
                'faculty' => 'Khoa Công nghệ Thông tin',
            ],
        );

        $this->call(CategorySeeder::class);

        $webCategory = Category::where('slug', 'thiet-ke-web')->firstOrFail();

        $classroom = Classroom::firstOrCreate(
            ['code' => 'WEB001'],
            [
                'teacher_id' => $teacher->id,
                'name' => 'Lập trình Web',
                'description' => 'Lớp học mẫu: PHP, Laravel và MySQL.',
                'outcomes' => "Nắm vững kiến thức nền tảng về PHP, Laravel và MySQL.\n"
                    ."Xây dựng được ứng dụng web theo mô hình MVC.\n"
                    .'Hoàn thành các bài tập thực hành và bài kiểm tra trắc nghiệm.',
                'category_id' => $webCategory->id,
            ],
        );

        if (! $classroom->category_id) {
            $classroom->update(['category_id' => $webCategory->id]);
        }

        $classroom->students()->syncWithoutDetaching([$student->id]);

        $lesson = Lesson::firstOrCreate(
            [
                'classroom_id' => $classroom->id,
                'title' => 'Bài 1: Giới thiệu Laravel',
            ],
            [
                'content' => "Laravel là một framework PHP mã nguồn mở, giúp xây dựng ứng dụng web nhanh chóng.\n\n"
                    .'Trong bài này, chúng ta làm quen với cấu trúc thư mục, routing, controller và Eloquent ORM.',
            ],
        );

        $quiz = Quiz::firstOrCreate(
            [
                'classroom_id' => $classroom->id,
                'title' => 'Kiểm tra bài 1',
            ],
            [
                'duration_minutes' => 15,
            ],
        );

        if ($quiz->questions()->doesntExist()) {
            Question::create([
                'quiz_id' => $quiz->id,
                'content' => 'Laravel là framework của ngôn ngữ lập trình nào?',
                'option_a' => 'PHP',
                'option_b' => 'Python',
                'option_c' => 'Java',
                'option_d' => 'JavaScript',
                'correct_option' => 'A',
            ]);

            Question::create([
                'quiz_id' => $quiz->id,
                'content' => 'Lệnh nào dùng để chạy migration trong Laravel?',
                'option_a' => 'php artisan migrate',
                'option_b' => 'php artisan serve',
                'option_c' => 'composer install',
                'option_d' => 'npm run dev',
                'correct_option' => 'A',
            ]);
        }
    }
}
