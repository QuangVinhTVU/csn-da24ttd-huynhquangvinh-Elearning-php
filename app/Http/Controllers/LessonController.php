<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Lesson;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class LessonController extends Controller
{
    public function store(Request $request, Classroom $classroom): RedirectResponse
    {
        abort_unless($classroom->isManagedBy($request->user()), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['nullable', 'string'],
            'video' => ['nullable', 'file', 'extensions:mp4,webm,ogg,mov,avi', 'max:51200'],
        ], [
            'title.required' => 'Vui lòng nhập tên bài học.',
            'video.extensions' => 'Video phải có định dạng mp4, webm, ogg, mov hoặc avi.',
            'video.max' => 'Video không được lớn hơn 50MB.',
        ]);

        if ($request->hasFile('video')) {
            $video = $request->file('video');
            $data['video_name'] = $video->getClientOriginalName();
            $data['video_mime'] = $video->getMimeType() ?: 'video/mp4';
            $data['video_size'] = $video->getSize() ?: 0;
            $data['video_data'] = $video->get();
        }

        unset($data['video']);
        $data['classroom_id'] = $classroom->id;

        $lesson = Lesson::create($data);

        return redirect()->route('lessons.show', $lesson)
            ->with('status', 'Đã thêm bài học.');
    }

    public function show(Request $request, Lesson $lesson): View
    {
        abort_unless($lesson->isAccessibleBy($request->user()), 403);

        $lesson->load(['classroom.teacher']);
        $isCompleted = $request->user()->isStudent() && $lesson->isCompletedBy($request->user());

        return view('lessons.show', compact('lesson', 'isCompleted'));
    }

    public function complete(Request $request, Lesson $lesson): RedirectResponse|JsonResponse
    {
        abort_unless($lesson->isAccessibleBy($request->user()), 403);

        $lesson->completedStudents()->syncWithoutDetaching([$request->user()->id]);

        if ($request->expectsJson()) {
            return response()->json(['completed' => true]);
        }

        return back()->with('status', 'Đã đánh dấu hoàn thành bài giảng.');
    }

    public function streamVideo(Request $request, Lesson $lesson): Response
    {
        abort_unless($lesson->isAccessibleBy($request->user()), 403);
        abort_unless($lesson->video_data !== null, 404);

        $data = $lesson->video_data;
        $size = strlen($data);
        $mime = $lesson->video_mime ?: 'video/mp4';
        $range = $request->header('Range');

        if ($range && preg_match('/bytes=(\d*)-(\d*)/', $range, $matches)) {
            $start = $matches[1] !== '' ? (int) $matches[1] : 0;
            $end = $matches[2] !== '' ? min((int) $matches[2], $size - 1) : $size - 1;

            if ($start <= $end && $start < $size) {
                $length = $end - $start + 1;

                return response(substr($data, $start, $length), 206, [
                    'Content-Type' => $mime,
                    'Content-Length' => (string) $length,
                    'Content-Range' => "bytes {$start}-{$end}/{$size}",
                    'Accept-Ranges' => 'bytes',
                ]);
            }
        }

        return response($data, 200, [
            'Content-Type' => $mime,
            'Content-Length' => (string) $size,
            'Accept-Ranges' => 'bytes',
        ]);
    }

    public function destroy(Request $request, Lesson $lesson): RedirectResponse
    {
        abort_unless($lesson->isManagedBy($request->user()), 403);

        $classroom = $lesson->classroom;
        $lesson->delete();

        return redirect()->route('classrooms.show', $classroom)
            ->with('status', 'Đã xoá bài học.');
    }
}
