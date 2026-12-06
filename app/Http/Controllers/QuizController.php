<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Submission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class QuizController extends Controller
{
    public function store(Request $request, Classroom $classroom): RedirectResponse
    {
        abort_unless($classroom->isManagedBy($request->user()), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:180'],
            'is_open' => ['nullable', 'boolean'],
            'questions' => ['nullable', 'array'],
            'questions.*.content' => ['required_with:questions', 'string'],
            'questions.*.option_a' => ['required_with:questions', 'string', 'max:255'],
            'questions.*.option_b' => ['required_with:questions', 'string', 'max:255'],
            'questions.*.option_c' => ['required_with:questions', 'string', 'max:255'],
            'questions.*.option_d' => ['required_with:questions', 'string', 'max:255'],
            'questions.*.correct_option' => ['required_with:questions', Rule::in(['A', 'B', 'C', 'D'])],
        ], [
            'title.required' => 'Vui lòng nhập tên bài kiểm tra.',
            'duration_minutes.required' => 'Vui lòng nhập thời gian làm bài.',
            'duration_minutes.integer' => 'Thời gian làm bài phải là số phút.',
            'duration_minutes.min' => 'Thời gian làm bài ít nhất 1 phút.',
            'duration_minutes.max' => 'Thời gian làm bài không quá 180 phút.',
            'questions.*.content.required_with' => 'Vui lòng nhập nội dung câu hỏi.',
            'questions.*.option_a.required_with' => 'Vui lòng nhập đáp án A.',
            'questions.*.option_b.required_with' => 'Vui lòng nhập đáp án B.',
            'questions.*.option_c.required_with' => 'Vui lòng nhập đáp án C.',
            'questions.*.option_d.required_with' => 'Vui lòng nhập đáp án D.',
            'questions.*.correct_option.required_with' => 'Vui lòng chọn đáp án đúng.',
        ]);

        $questionsInput = $data['questions'] ?? [];

        $quiz = DB::transaction(function () use ($classroom, $data, $questionsInput) {
            $quiz = Quiz::create([
                'classroom_id' => $classroom->id,
                'title' => $data['title'],
                'duration_minutes' => $data['duration_minutes'],
                'is_open' => array_key_exists('is_open', $data) ? (bool) $data['is_open'] : true,
            ]);

            foreach ($questionsInput as $item) {
                Question::create([
                    'quiz_id' => $quiz->id,
                    'content' => $item['content'],
                    'option_a' => $item['option_a'],
                    'option_b' => $item['option_b'],
                    'option_c' => $item['option_c'],
                    'option_d' => $item['option_d'],
                    'correct_option' => $item['correct_option'],
                ]);
            }

            return $quiz;
        });

        if ($questionsInput !== []) {
            return redirect()->route('classrooms.show', $classroom)
                ->with('status', 'Đã tạo bài kiểm tra kèm '.count($questionsInput).' câu hỏi.');
        }

        return redirect()->route('quizzes.show', $quiz)
            ->with('status', 'Đã tạo bài kiểm tra. Hãy thêm câu hỏi bên dưới.');
    }

    public function toggle(Request $request, Quiz $quiz): RedirectResponse
    {
        abort_unless($quiz->isManagedBy($request->user()), 403);

        $quiz->update(['is_open' => ! $quiz->is_open]);

        return back()->with('status', $quiz->is_open ? 'Đã mở bài kiểm tra.' : 'Đã đóng bài kiểm tra.');
    }

    public function show(Request $request, Quiz $quiz): View
    {
        abort_unless($quiz->isAccessibleBy($request->user()), 403);

        $quiz->load(['classroom.teacher', 'questions', 'submissions.student']);

        $submission = $request->user()->isStudent()
            ? $quiz->submissionBy($request->user())
            : null;

        return view('quizzes.show', compact('quiz', 'submission'));
    }

    public function destroy(Request $request, Quiz $quiz): RedirectResponse
    {
        abort_unless($quiz->isManagedBy($request->user()), 403);

        $classroom = $quiz->classroom;
        $quiz->delete();

        return redirect()->route('classrooms.show', $classroom)
            ->with('status', 'Đã xoá bài kiểm tra.');
    }

    public function take(Request $request, Quiz $quiz): View|RedirectResponse
    {
        abort_unless($quiz->isAccessibleBy($request->user()), 403);

        if ($quiz->submissionBy($request->user())) {
            return redirect()->route('quizzes.result', $quiz)
                ->with('status', 'Bạn đã làm bài kiểm tra này.');
        }

        if (! $quiz->is_open) {
            return redirect()->route('quizzes.show', $quiz)
                ->withErrors(['quiz' => 'Bài kiểm tra này hiện đang đóng.']);
        }

        $quiz->load('questions');

        if ($quiz->questions->isEmpty()) {
            return redirect()->route('quizzes.show', $quiz)
                ->withErrors(['quiz' => 'Bài kiểm tra chưa có câu hỏi.']);
        }

        return view('quizzes.take', compact('quiz'));
    }

    public function submit(Request $request, Quiz $quiz): RedirectResponse
    {
        abort_unless($quiz->isAccessibleBy($request->user()), 403);

        if ($quiz->submissionBy($request->user())) {
            return redirect()->route('quizzes.result', $quiz);
        }

        if (! $quiz->is_open) {
            return redirect()->route('quizzes.show', $quiz)
                ->withErrors(['quiz' => 'Bài kiểm tra này hiện đang đóng.']);
        }

        $quiz->load('questions');

        if ($quiz->questions->isEmpty()) {
            return redirect()->route('quizzes.show', $quiz)
                ->withErrors(['quiz' => 'Bài kiểm tra chưa có câu hỏi.']);
        }

        $rules = [];
        foreach ($quiz->questions as $question) {
            $rules['answers.'.$question->id] = ['required', Rule::in(['A', 'B', 'C', 'D'])];
        }

        $request->validate($rules, [
            'answers.*.required' => 'Vui lòng chọn đáp án cho tất cả câu hỏi.',
            'answers.*.in' => 'Đáp án không hợp lệ.',
        ]);

        $answers = $request->input('answers', []);
        $correct = 0;

        foreach ($quiz->questions as $question) {
            if (($answers[$question->id] ?? null) === $question->correct_option) {
                $correct++;
            }
        }

        $score = round($correct / $quiz->questions->count() * 100, 2);

        Submission::create([
            'quiz_id' => $quiz->id,
            'student_id' => $request->user()->id,
            'score' => $score,
            'answers' => $answers,
        ]);

        return redirect()->route('quizzes.result', $quiz)
            ->with('status', 'Bạn đã nộp bài thành công.');
    }

    public function result(Request $request, Quiz $quiz): View|RedirectResponse
    {
        abort_unless($quiz->isAccessibleBy($request->user()), 403);

        $submission = $quiz->submissionBy($request->user());

        if (! $submission) {
            return redirect()->route('quizzes.show', $quiz)
                ->withErrors(['quiz' => 'Bạn chưa làm bài kiểm tra này.']);
        }

        $quiz->load(['classroom.teacher', 'questions']);

        $correct = 0;
        foreach ($quiz->questions as $question) {
            if (($submission->answers[$question->id] ?? null) === $question->correct_option) {
                $correct++;
            }
        }

        return view('quizzes.result', compact('quiz', 'submission', 'correct'));
    }
}
