<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Classroom;
use App\Models\Document;
use App\Models\Lesson;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ClassroomFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_create_content_and_student_can_learn(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);

        $this->actingAs($teacher)
            ->post('/classes', [
                'name' => 'Lớp kiểm thử',
                'description' => 'Mô tả',
                'outcomes' => "Hiểu kiến thức cốt lõi\nÁp dụng thực tế",
            ])
            ->assertRedirect();

        $classroom = Classroom::firstOrFail();

        $this->actingAs($teacher)
            ->post("/classes/{$classroom->id}/lessons", [
                'title' => 'Bài 1',
                'content' => 'Nội dung bài 1',
            ])
            ->assertRedirect();

        $lesson = Lesson::firstOrFail();

        $this->actingAs($teacher)
            ->post("/classes/{$classroom->id}/quizzes", [
                'title' => 'Kiểm tra 1',
                'duration_minutes' => 10,
            ])
            ->assertRedirect();

        $quiz = Quiz::firstOrFail();

        $this->actingAs($teacher)
            ->post("/quizzes/{$quiz->id}/questions", [
                'content' => 'Câu hỏi 1?',
                'option_a' => 'Đáp án A',
                'option_b' => 'Đáp án B',
                'option_c' => 'Đáp án C',
                'option_d' => 'Đáp án D',
                'correct_option' => 'A',
            ])
            ->assertRedirect();

        $question = Question::firstOrFail();

        $this->actingAs($teacher)
            ->get('/')
            ->assertOk()
            ->assertSee('Lớp kiểm thử');

        $this->actingAs($teacher)
            ->get("/classes/{$classroom->id}")
            ->assertOk()
            ->assertSee($classroom->code);

        $this->actingAs($teacher)
            ->get("/quizzes/{$quiz->id}")
            ->assertOk()
            ->assertSee('Câu hỏi 1?');

        $this->actingAs($student)
            ->post('/classes/join', ['code' => $classroom->code])
            ->assertRedirect();

        $this->actingAs($student)
            ->get("/classes/{$classroom->id}")
            ->assertOk()
            ->assertSee('Bài 1')
            ->assertSee('Hiểu kiến thức cốt lõi');

        $this->actingAs($student)
            ->get("/lessons/{$lesson->id}")
            ->assertOk()
            ->assertSee('Nội dung bài 1');

        $this->actingAs($student)
            ->get("/quizzes/{$quiz->id}/take")
            ->assertOk();

        $this->actingAs($student)
            ->post("/quizzes/{$quiz->id}/submit", [
                'answers' => [$question->id => 'A'],
            ])
            ->assertRedirect("/quizzes/{$quiz->id}/result");

        $submission = Submission::firstOrFail();

        $this->assertSame(100.0, $submission->score);

        $this->actingAs($student)
            ->get("/quizzes/{$quiz->id}/result")
            ->assertOk()
            ->assertSee('100');
    }

    public function test_student_cannot_view_a_class_they_have_not_joined(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);

        $classroom = Classroom::create([
            'teacher_id' => $teacher->id,
            'name' => 'Lớp riêng',
            'code' => 'ABC123',
        ]);

        $this->actingAs($student)
            ->get("/classes/{$classroom->id}")
            ->assertForbidden();
    }

    public function test_student_can_browse_library_and_self_enroll(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);

        $classroom = Classroom::create([
            'teacher_id' => $teacher->id,
            'name' => 'Chuyên đề Linux',
            'description' => 'Quản trị hệ thống Linux',
            'code' => 'LNX001',
        ]);

        $this->actingAs($student)
            ->get('/courses/library')
            ->assertOk()
            ->assertSee('Chuyên đề Linux')
            ->assertSee('Ghi danh tôi');

        $this->actingAs($student)
            ->post("/classes/{$classroom->id}/enroll")
            ->assertRedirect("/classes/{$classroom->id}");

        $this->actingAs($student)
            ->get('/courses/library')
            ->assertOk()
            ->assertSee('Vào học');

        $this->actingAs($student)
            ->get('/')
            ->assertOk()
            ->assertSee('Chuyên đề Linux');

        $this->actingAs($student)
            ->get('/my-courses')
            ->assertOk()
            ->assertSee('Chuyên đề Linux');

        $this->actingAs($teacher)
            ->post("/classes/{$classroom->id}/enroll")
            ->assertForbidden();
    }

    public function test_user_can_login_with_email_and_password(): void
    {
        $student = User::factory()->create([
            'role' => User::ROLE_STUDENT,
            'password' => '12345678',
        ]);

        $this->post('/login', [
            'email' => $student->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->post('/login', [
            'email' => $student->email,
            'password' => '12345678',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($student);
    }

    public function test_document_is_stored_in_database_and_downloadable(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);

        $classroom = Classroom::create([
            'teacher_id' => $teacher->id,
            'name' => 'Lớp Tài liệu',
            'code' => 'DOC001',
        ]);
        $classroom->students()->attach($student->id);

        $lesson = Lesson::create([
            'classroom_id' => $classroom->id,
            'title' => 'Bài 1',
        ]);

        $pdfContent = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF";
        $file = UploadedFile::fake()->createWithContent('tai-lieu.pdf', $pdfContent);

        $this->actingAs($teacher)
            ->post("/lessons/{$lesson->id}/documents", [
                'title' => 'Slide bài 1',
                'file' => $file,
            ])
            ->assertRedirect("/lessons/{$lesson->id}");

        $document = Document::firstOrFail();
        $this->assertSame('tai-lieu.pdf', $document->original_name);
        $this->assertSame($pdfContent, $document->file_data);

        $response = $this->actingAs($student)
            ->get("/documents/{$document->id}/download")
            ->assertOk();

        $this->assertSame($pdfContent, $response->getContent());

        $this->actingAs($teacher)
            ->delete("/documents/{$document->id}")
            ->assertRedirect("/lessons/{$lesson->id}");

        $this->assertDatabaseCount('tai_lieu', 0);
    }

    public function test_only_admin_can_manage_categories(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);

        $this->actingAs($student)->get('/categories')->assertForbidden();
        $this->actingAs($student)->post('/categories', ['name' => 'Hack'])->assertForbidden();
        $this->actingAs($teacher)->get('/categories')->assertForbidden();
        $this->actingAs($teacher)->post('/categories', ['name' => 'GV Tạo'])->assertForbidden();

        $this->actingAs($admin)
            ->post('/categories', [
                'name' => 'Trí tuệ nhân tạo',
                'icon' => 'fa-solid fa-code',
                'gradient' => 'linear-gradient(135deg, #e65c00, #f9d423)',
            ])
            ->assertRedirect('/categories');

        $category = Category::firstOrFail();
        $this->assertSame('tri-tue-nhan-tao', $category->slug);

        $this->actingAs($admin)
            ->put("/categories/{$category->id}", [
                'name' => 'AI & Học máy',
                'icon' => 'fa-solid fa-chart-pie',
                'gradient' => 'linear-gradient(135deg, #11998e, #38ef7d)',
            ])
            ->assertRedirect('/categories');

        $this->assertSame('AI & Học máy', $category->fresh()->name);

        $this->actingAs($admin)
            ->delete("/categories/{$category->id}")
            ->assertRedirect('/categories');

        $this->assertDatabaseCount('danh_muc', 0);
    }

    public function test_teacher_can_update_course_create_multiple_lessons_and_upload_multiple_file_types(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);

        $category = Category::create([
            'name' => 'Lập trình',
            'slug' => 'lap-trinh',
        ]);

        $classroom = Classroom::create([
            'teacher_id' => $teacher->id,
            'name' => 'Khóa học cũ',
            'code' => 'UPD001',
        ]);

        $this->actingAs($student)
            ->put("/classes/{$classroom->id}", ['name' => 'Hack'])
            ->assertForbidden();

        $this->actingAs($teacher)
            ->put("/classes/{$classroom->id}", [
                'name' => 'Khóa học đã cập nhật',
                'description' => 'Mô tả mới',
                'outcomes' => "Mục tiêu 1\nMục tiêu 2",
                'category_id' => $category->id,
            ])
            ->assertRedirect("/classes/{$classroom->id}");

        $classroom->refresh();
        $this->assertSame('Khóa học đã cập nhật', $classroom->name);
        $this->assertSame($category->id, $classroom->category_id);

        $this->actingAs($teacher)->post("/classes/{$classroom->id}/lessons", ['title' => 'Bài 1'])->assertRedirect();
        $this->actingAs($teacher)->post("/classes/{$classroom->id}/lessons", ['title' => 'Bài 2'])->assertRedirect();

        $this->assertSame(2, $classroom->lessons()->count());

        $lesson = $classroom->lessons()->firstOrFail();

        $this->actingAs($teacher)
            ->post("/lessons/{$lesson->id}/documents", [
                'files' => [
                    UploadedFile::fake()->createWithContent('ghi-chu.txt', 'hello'),
                    UploadedFile::fake()->create('so-do.png', 10, 'image/png'),
                    UploadedFile::fake()->create('tai-lieu.pdf', 10, 'application/pdf'),
                ],
            ])
            ->assertRedirect("/lessons/{$lesson->id}");

        $this->assertSame(3, $lesson->documents()->count());

        $emptyClassroom = Classroom::create([
            'teacher_id' => $teacher->id,
            'name' => 'Lớp chưa có bài học',
            'code' => 'DOC002',
        ]);

        $this->actingAs($teacher)
            ->post("/classes/{$emptyClassroom->id}/documents", [
                'files' => [
                    UploadedFile::fake()->createWithContent('de-cuong.docx', 'noi dung docx'),
                    UploadedFile::fake()->createWithContent('bai-tap.rar', 'noi dung rar'),
                ],
            ])
            ->assertRedirect("/classes/{$emptyClassroom->id}");

        $this->assertSame(0, $emptyClassroom->lessons()->count());
        $this->assertSame(2, $emptyClassroom->documents()->count());
    }

    public function test_teacher_can_create_quiz_inline_and_toggle_open_close(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);

        $classroom = Classroom::create([
            'teacher_id' => $teacher->id,
            'name' => 'Lớp Trắc nghiệm',
            'code' => 'QUIZ01',
        ]);
        $classroom->students()->attach($student->id);

        $this->actingAs($teacher)
            ->post("/classes/{$classroom->id}/quizzes", [
                'title' => 'Kiểm tra nhanh',
                'duration_minutes' => 10,
                'is_open' => '0',
                'questions' => [
                    [
                        'content' => '2 + 2 bằng mấy?',
                        'option_a' => '3',
                        'option_b' => '4',
                        'option_c' => '5',
                        'option_d' => '6',
                        'correct_option' => 'B',
                    ],
                ],
            ])
            ->assertRedirect("/classes/{$classroom->id}");

        $quiz = Quiz::firstOrFail();
        $this->assertFalse($quiz->is_open);
        $this->assertSame(1, $quiz->questions()->count());

        $this->actingAs($student)
            ->get("/quizzes/{$quiz->id}/take")
            ->assertRedirect("/quizzes/{$quiz->id}")
            ->assertSessionHasErrors('quiz');

        $this->actingAs($teacher)
            ->patch("/quizzes/{$quiz->id}/toggle")
            ->assertRedirect();

        $this->assertTrue($quiz->fresh()->is_open);

        $question = $quiz->questions()->firstOrFail();

        $this->actingAs($student)
            ->get("/quizzes/{$quiz->id}/take")
            ->assertOk();

        $this->actingAs($student)
            ->post("/quizzes/{$quiz->id}/submit", [
                'answers' => [$question->id => 'B'],
            ])
            ->assertRedirect("/quizzes/{$quiz->id}/result");

        $this->actingAs($student)
            ->get("/quizzes/{$quiz->id}/result")
            ->assertOk()
            ->assertSee('100')
            ->assertSee('Đáp án đúng');
    }

    public function test_lesson_video_is_stored_in_database_and_streamable(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);
        $outsider = User::factory()->create(['role' => User::ROLE_STUDENT]);

        $classroom = Classroom::create([
            'teacher_id' => $teacher->id,
            'name' => 'Lớp Video',
            'code' => 'VID001',
        ]);
        $classroom->students()->attach($student->id);

        $videoBytes = str_repeat('MP4DATA', 20);
        $videoFile = UploadedFile::fake()->createWithContent('bai-1.mp4', $videoBytes);

        $this->actingAs($teacher)
            ->post("/classes/{$classroom->id}/lessons", [
                'title' => 'Video bài 1',
                'video' => $videoFile,
            ])
            ->assertRedirect();

        $lesson = Lesson::firstOrFail();
        $this->assertTrue($lesson->hasVideo());
        $this->assertSame('bai-1.mp4', $lesson->video_name);
        $this->assertSame($videoBytes, $lesson->video_data);

        $response = $this->actingAs($student)
            ->get("/lessons/{$lesson->id}/video")
            ->assertOk();

        $this->assertSame($videoBytes, $response->getContent());

        $this->actingAs($outsider)
            ->get("/lessons/{$lesson->id}/video")
            ->assertForbidden();
    }

    public function test_student_progress_includes_completed_videos_and_quizzes(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);

        $classroom = Classroom::create([
            'teacher_id' => $teacher->id,
            'name' => 'Lớp Tiến độ',
            'code' => 'PRG001',
        ]);
        $classroom->students()->attach($student->id);

        $lesson = Lesson::create([
            'classroom_id' => $classroom->id,
            'title' => 'Video 1',
            'video_name' => 'video-1.mp4',
            'video_mime' => 'video/mp4',
            'video_size' => 100,
            'video_data' => 'MP4',
        ]);

        $quiz = Quiz::create([
            'classroom_id' => $classroom->id,
            'title' => 'Quiz 1',
            'duration_minutes' => 10,
        ]);

        $question = Question::create([
            'quiz_id' => $quiz->id,
            'content' => '1 + 1 = ?',
            'option_a' => '1',
            'option_b' => '2',
            'option_c' => '3',
            'option_d' => '4',
            'correct_option' => 'B',
        ]);

        $this->actingAs($teacher)
            ->post("/lessons/{$lesson->id}/complete")
            ->assertForbidden();

        $this->actingAs($student)
            ->get("/classes/{$classroom->id}")
            ->assertOk()
            ->assertSee('0/2 mục')
            ->assertSee('0%');

        $this->actingAs($student)
            ->post("/lessons/{$lesson->id}/complete")
            ->assertRedirect();

        $this->actingAs($student)
            ->get('/my-courses')
            ->assertOk()
            ->assertSee('1/2 mục (50%)');

        $this->actingAs($teacher)
            ->get("/classes/{$classroom->id}")
            ->assertOk()
            ->assertSee($student->name)
            ->assertSee('50%');

        $this->actingAs($student)
            ->post("/quizzes/{$quiz->id}/submit", [
                'answers' => [$question->id => 'B'],
            ])
            ->assertRedirect();

        $this->actingAs($student)
            ->get("/classes/{$classroom->id}")
            ->assertOk()
            ->assertSee('2/2 mục')
            ->assertSee('100%');
    }

    public function test_private_course_requires_password_or_teacher_approval(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $studentA = User::factory()->create(['role' => User::ROLE_STUDENT]);
        $studentB = User::factory()->create(['role' => User::ROLE_STUDENT]);
        $studentC = User::factory()->create(['role' => User::ROLE_STUDENT]);

        $this->actingAs($teacher)
            ->post('/classes', [
                'name' => 'Khóa học Riêng tư',
                'visibility' => Classroom::VISIBILITY_PRIVATE,
                'enrollment_password' => 'secret123',
            ])
            ->assertRedirect();

        $classroom = Classroom::firstOrFail();
        $this->assertTrue($classroom->isPrivate());

        // Student A: sai mật khẩu -> bị từ chối
        $this->actingAs($studentA)
            ->post("/classes/{$classroom->id}/enroll", ['enrollment_password' => 'wrong'])
            ->assertSessionHasErrors('enrollment_password');

        $this->actingAs($studentA)->get("/classes/{$classroom->id}")->assertForbidden();

        // Student A: đúng mật khẩu -> vào lớp ngay
        $this->actingAs($studentA)
            ->post("/classes/{$classroom->id}/enroll", ['enrollment_password' => 'secret123'])
            ->assertRedirect("/classes/{$classroom->id}");

        $this->actingAs($studentA)->get("/classes/{$classroom->id}")->assertOk();

        // Student B: không nhập mật khẩu -> gửi yêu cầu chờ duyệt
        $this->actingAs($studentB)
            ->post("/classes/{$classroom->id}/enroll")
            ->assertRedirect();

        $this->actingAs($studentB)->get("/classes/{$classroom->id}")->assertForbidden();

        // Giảng viên duyệt Student B
        $this->actingAs($teacher)
            ->patch("/classes/{$classroom->id}/students/{$studentB->id}/approve")
            ->assertRedirect();

        $this->actingAs($studentB)->get("/classes/{$classroom->id}")->assertOk();

        // Student C: xin duyệt rồi bị giảng viên từ chối
        $this->actingAs($studentC)
            ->post("/classes/{$classroom->id}/enroll")
            ->assertRedirect();

        $this->actingAs($teacher)
            ->delete("/classes/{$classroom->id}/students/{$studentC->id}/reject")
            ->assertRedirect();

        $this->actingAs($studentC)->get("/classes/{$classroom->id}")->assertForbidden();

        // Student D nhập mã khóa học riêng tư qua /classes/join không có mật khẩu -> chỉ vào hàng chờ duyệt, chưa được vào lớp
        $studentD = User::factory()->create(['role' => User::ROLE_STUDENT]);
        $this->actingAs($studentD)
            ->post('/classes/join', ['code' => $classroom->code])
            ->assertRedirect();

        $this->actingAs($studentD)->get("/classes/{$classroom->id}")->assertForbidden();

        // Student D nhập mã kèm mật khẩu sai -> báo lỗi, vẫn bị chặn
        $this->actingAs($studentD)
            ->post('/classes/join', [
                'code' => $classroom->code,
                'enrollment_password' => 'wrong',
            ])
            ->assertSessionHasErrors('enrollment_password');

        $this->actingAs($studentD)->get("/classes/{$classroom->id}")->assertForbidden();

        // Student D nhập mã kèm mật khẩu đúng -> vào lớp ngay
        $this->actingAs($studentD)
            ->post('/classes/join', [
                'code' => $classroom->code,
                'enrollment_password' => 'secret123',
            ])
            ->assertRedirect("/classes/{$classroom->id}");

        $this->actingAs($studentD)->get("/classes/{$classroom->id}")->assertOk();
    }

    public function test_teacher_can_remove_student_from_own_course(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $otherTeacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);

        $classroom = Classroom::create([
            'teacher_id' => $teacher->id,
            'name' => 'Lớp Quản lý SV',
            'code' => 'RMV001',
        ]);
        $classroom->students()->attach($student->id);

        $this->actingAs($otherTeacher)
            ->delete("/classes/{$classroom->id}/students/{$student->id}")
            ->assertForbidden();

        $this->actingAs($student)
            ->delete("/classes/{$classroom->id}/students/{$student->id}")
            ->assertForbidden();

        $this->actingAs($teacher)
            ->delete("/classes/{$classroom->id}/students/{$student->id}")
            ->assertRedirect();

        $this->assertFalse($classroom->students()->where('nguoi_dung.id', $student->id)->exists());
        $this->actingAs($student)->get("/classes/{$classroom->id}")->assertForbidden();
    }

    public function test_admin_can_manage_teachers_students_and_course_assignments(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);

        // Non-admin bị chặn
        $this->actingAs($teacher)->get('/admin/users')->assertForbidden();
        $this->actingAs($student)->get('/admin/courses')->assertForbidden();

        // Admin xem dashboard, danh sách tài khoản (thứ tự: Admin -> Giảng viên -> Học viên), khóa học
        $this->actingAs($admin)->get('/')->assertOk()->assertSee('Bảng Điều Khiển Quản Trị');
        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk()
            ->assertSeeInOrder([$admin->email, $teacher->email, $student->email]);
        $this->actingAs($admin)->get('/admin/courses')->assertOk();

        // Admin tạo GV và SV
        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'GV Mới',
            'email' => 'gvmoi@example.com',
            'password' => '12345678',
            'role' => User::ROLE_TEACHER,
            'faculty' => 'Khoa CNTT',
        ])->assertRedirect('/admin/users');

        $newTeacher = User::where('email', 'gvmoi@example.com')->firstOrFail();

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'SV Mới',
            'email' => 'svmoi@example.com',
            'password' => '12345678',
            'role' => User::ROLE_STUDENT,
        ])->assertRedirect('/admin/users');

        $newStudent = User::where('email', 'svmoi@example.com')->firstOrFail();

        // Admin sửa GV
        $this->actingAs($admin)->put("/admin/users/{$newTeacher->id}", [
            'name' => 'GV Đã Sửa',
            'email' => 'gvmoi@example.com',
            'role' => User::ROLE_TEACHER,
            'faculty' => 'Khoa Toán',
        ])->assertRedirect('/admin/users');

        $this->assertSame('GV Đã Sửa', $newTeacher->fresh()->name);

        // Admin tạo khóa học, gán GV và SV
        $this->actingAs($admin)->post('/admin/courses', [
            'name' => 'Khóa học Admin tạo',
            'teacher_id' => $teacher->id,
        ])->assertRedirect('/admin/courses');

        $course = Classroom::where('name', 'Khóa học Admin tạo')->firstOrFail();

        $this->actingAs($admin)->patch("/admin/courses/{$course->id}/teacher", [
            'teacher_id' => $newTeacher->id,
        ])->assertRedirect();

        $this->assertSame($newTeacher->id, $course->fresh()->teacher_id);

        $this->actingAs($admin)->post("/admin/courses/{$course->id}/students", [
            'student_id' => $newStudent->id,
        ])->assertRedirect();

        $this->assertTrue($course->students()->where('nguoi_dung.id', $newStudent->id)->exists());

        // Admin xoá GV mới tạo
        $this->actingAs($admin)->delete("/admin/users/{$newTeacher->id}")->assertRedirect('/admin/users');
        $this->assertNull(User::find($newTeacher->id));
    }

    public function test_student_and_teacher_cannot_edit_own_faculty(): void
    {
        $student = User::factory()->create([
            'role' => User::ROLE_STUDENT,
            'faculty' => 'Khoa CNTT',
        ]);

        $teacher = User::factory()->create([
            'role' => User::ROLE_TEACHER,
            'faculty' => 'Khoa Toán',
        ]);

        $this->actingAs($student)
            ->put('/profile', [
                'name' => 'SV Đã Đổi Tên',
                'email' => $student->email,
                'faculty' => 'Khoa Khác',
            ])
            ->assertRedirect('/profile');

        $student->refresh();
        $this->assertSame('SV Đã Đổi Tên', $student->name);
        $this->assertSame('Khoa CNTT', $student->faculty);

        $this->actingAs($teacher)
            ->put('/profile', [
                'name' => 'GV Đã Đổi Tên',
                'email' => $teacher->email,
                'faculty' => 'Khoa Khác',
            ])
            ->assertRedirect('/profile');

        $teacher->refresh();
        $this->assertSame('GV Đã Đổi Tên', $teacher->name);
        $this->assertSame('Khoa Toán', $teacher->faculty);
    }

    public function test_public_registration_always_creates_student_account(): void
    {
        $this->post('/register', [
            'name' => 'Người đăng ký',
            'email' => 'newstudent@example.com',
            'password' => '12345678',
            'password_confirmation' => '12345678',
            'role' => User::ROLE_TEACHER,
        ])->assertRedirect('/');

        $user = User::where('email', 'newstudent@example.com')->firstOrFail();
        $this->assertSame(User::ROLE_STUDENT, $user->role);
    }

    public function test_notifications_work_for_teacher_and_student(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);

        $classroom = Classroom::create([
            'teacher_id' => $teacher->id,
            'name' => 'Lập trình PHP',
            'code' => 'NTF001',
            'visibility' => Classroom::VISIBILITY_PRIVATE,
        ]);

        $quiz = Quiz::create([
            'classroom_id' => $classroom->id,
            'title' => 'Kiểm tra giữa kỳ',
            'duration_minutes' => 15,
        ]);

        $question = Question::create([
            'quiz_id' => $quiz->id,
            'content' => 'PHP là gì?',
            'option_a' => 'Ngôn ngữ lập trình',
            'option_b' => 'Hệ điều hành',
            'option_c' => 'Trình duyệt',
            'option_d' => 'Phần cứng',
            'correct_option' => 'A',
        ]);

        // Học viên xin duyệt -> cả GV và HV đều có thông báo
        $this->actingAs($student)->post("/classes/{$classroom->id}/enroll")->assertRedirect();

        $this->actingAs($teacher)
            ->get('/')
            ->assertOk()
            ->assertSee('xin duyệt vào khóa học');

        $this->actingAs($student)
            ->get('/')
            ->assertOk()
            ->assertSee('đang chờ giảng viên duyệt');

        // GV duyệt -> HV nộp bài -> GV thấy thông báo đã nộp, HV thấy kết quả
        $this->actingAs($teacher)->patch("/classes/{$classroom->id}/students/{$student->id}/approve")->assertRedirect();

        $this->actingAs($student)
            ->post("/quizzes/{$quiz->id}/submit", ['answers' => [$question->id => 'A']])
            ->assertRedirect();

        $this->actingAs($teacher)
            ->get('/')
            ->assertOk()
            ->assertSee('đã nộp')
            ->assertSee('id="notiBadge"', false);

        $this->actingAs($teacher)
            ->postJson('/notifications/read')
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->actingAs($teacher)
            ->get('/')
            ->assertOk()
            ->assertSee('Đã xem tất cả')
            ->assertDontSee('id="notiBadge"', false);

        $this->actingAs($student)
            ->get('/')
            ->assertOk()
            ->assertSee('Bạn đã được ghi danh')
            ->assertSee('Kiểm tra giữa kỳ');
    }
}
