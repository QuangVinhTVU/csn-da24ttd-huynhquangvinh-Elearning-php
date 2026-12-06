<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Document;
use App\Models\Lesson;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;

class DocumentController extends Controller
{
    public const ALLOWED_EXTENSIONS = [
        'pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx',
        'txt', 'csv', 'md', 'json',
        'zip', 'rar', '7z',
        'jpg', 'jpeg', 'png', 'gif', 'webp',
        'mp3', 'wav',
    ];

    public function store(Request $request, Lesson $lesson): RedirectResponse
    {
        abort_unless($lesson->isManagedBy($request->user()), 403);

        $count = $this->saveUploadedDocuments($request, $lesson->classroom_id, $lesson->id);

        return redirect()->route('lessons.show', $lesson)
            ->with('status', $count > 1 ? "Đã tải lên {$count} tài liệu vào CSDL." : 'Đã tải lên tài liệu vào CSDL.');
    }

    public function storeForClassroom(Request $request, Classroom $classroom): RedirectResponse
    {
        abort_unless($classroom->isManagedBy($request->user()), 403);

        $count = $this->saveUploadedDocuments($request, $classroom->id);

        return redirect()->route('classrooms.show', $classroom)
            ->with('status', $count > 1 ? "Đã tải lên {$count} tài liệu vào CSDL." : 'Đã tải lên tài liệu vào CSDL.');
    }

    public function download(Request $request, Document $document): Response
    {
        abort_unless($document->isAccessibleBy($request->user()), 403);

        $extension = pathinfo($document->original_name, PATHINFO_EXTENSION);
        $name = $document->title.(($extension !== '') ? '.'.$extension : '');
        $fallbackName = preg_replace('/[^\x20-\x7E]/', '_', $name) ?: 'document';

        return response($document->file_data, 200, [
            'Content-Type' => $document->mime_type ?: 'application/octet-stream',
            'Content-Length' => (string) strlen($document->file_data),
            'Content-Disposition' => 'attachment; filename="'.$fallbackName.'"; filename*=UTF-8\'\''.rawurlencode($name),
        ]);
    }

    public function destroy(Request $request, Document $document): RedirectResponse
    {
        abort_unless($document->isManagedBy($request->user()), 403);

        $lesson = $document->lesson;
        $classroom = $document->ownerClassroom();
        $document->delete();

        if (! $lesson || $request->input('redirect_to') === 'classroom') {
            return redirect()->route('classrooms.show', $classroom)
                ->with('status', 'Đã xoá tài liệu.');
        }

        return redirect()->route('lessons.show', $lesson)
            ->with('status', 'Đã xoá tài liệu.');
    }

    private function saveUploadedDocuments(Request $request, int $classroomId, ?int $lessonId = null): int
    {
        $extensions = implode(',', self::ALLOWED_EXTENSIONS);

        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'file' => ['required_without:files', 'file', 'extensions:'.$extensions, 'max:20480'],
            'files' => ['required_without:file', 'array', 'min:1'],
            'files.*' => ['file', 'extensions:'.$extensions, 'max:20480'],
        ], [
            'file.required_without' => 'Vui lòng chọn ít nhất một tệp tài liệu.',
            'files.required_without' => 'Vui lòng chọn ít nhất một tệp tài liệu.',
            'file.extensions' => 'Định dạng tệp không được hỗ trợ.',
            'files.*.extensions' => 'Định dạng tệp không được hỗ trợ.',
            'file.max' => 'Mỗi tài liệu không được lớn hơn 20MB.',
            'files.*.max' => 'Mỗi tài liệu không được lớn hơn 20MB.',
        ]);

        /** @var list<UploadedFile> $uploadedFiles */
        $uploadedFiles = $request->hasFile('files')
            ? $request->file('files')
            : [$request->file('file')];

        $customTitle = trim((string) ($data['title'] ?? ''));

        foreach ($uploadedFiles as $index => $file) {
            $baseName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) ?: 'Tài liệu';
            $title = $customTitle !== ''
                ? (count($uploadedFiles) > 1 ? $customTitle.' ('.($index + 1).')' : $customTitle)
                : $baseName;

            Document::create([
                'classroom_id' => $classroomId,
                'lesson_id' => $lessonId,
                'title' => $title,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'file_size' => $file->getSize() ?: 0,
                'file_data' => $file->get(),
            ]);
        }

        return count($uploadedFiles);
    }
}
