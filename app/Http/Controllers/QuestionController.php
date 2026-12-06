<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class QuestionController extends Controller
{
    public function store(Request $request, Quiz $quiz): RedirectResponse
    {
        abort_unless($quiz->isManagedBy($request->user()), 403);

        $data = $request->validate([
            'content' => ['required', 'string'],
            'option_a' => ['required', 'string', 'max:255'],
            'option_b' => ['required', 'string', 'max:255'],
            'option_c' => ['required', 'string', 'max:255'],
            'option_d' => ['required', 'string', 'max:255'],
            'correct_option' => ['required', Rule::in(['A', 'B', 'C', 'D'])],
        ], [
            'content.required' => 'Vui lòng nhập nội dung câu hỏi.',
            'option_a.required' => 'Vui lòng nhập đáp án A.',
            'option_b.required' => 'Vui lòng nhập đáp án B.',
            'option_c.required' => 'Vui lòng nhập đáp án C.',
            'option_d.required' => 'Vui lòng nhập đáp án D.',
            'correct_option.required' => 'Vui lòng chọn đáp án đúng.',
        ]);

        $data['quiz_id'] = $quiz->id;

        Question::create($data);

        return redirect()->route('quizzes.show', $quiz)
            ->with('status', 'Đã thêm câu hỏi.');
    }

    public function destroy(Request $request, Question $question): RedirectResponse
    {
        $quiz = $question->quiz;

        abort_unless($quiz->isManagedBy($request->user()), 403);

        $question->delete();

        return redirect()->route('quizzes.show', $quiz)
            ->with('status', 'Đã xoá câu hỏi.');
    }
}
