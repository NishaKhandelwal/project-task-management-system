<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\File;

class AttachmentController extends Controller
{
    use AuthorizesRequests;

    public function store(Request $request, string $task)
    {
        $task = $this->task($task);

        $types = config('attachments.extensions');
        $maxKb = config('attachments.max_kb');
        $allowed = strtoupper(implode(', ', $types));
        $wrongType = "This file was not uploaded. Only {$allowed} files are allowed.";

        $request->validate([
            'file' => [
                'required',
                File::types($types)->max($maxKb),
                'extensions:'.implode(',', $types),
            ],
        ], [
            'file.required' => 'Please choose a file.',
            'file.mimes' => $wrongType,
            'file.extensions' => $wrongType,
            'file.max' => 'This file was not uploaded. The maximum size is '.($maxKb / 1024).' MB.',
            'file.uploaded' => 'This file could not be uploaded. It may be too large.',
        ]);

        $file = $request->file('file');
        $disk = config('filesystems.attachments');
        $path = "tasks/{$task->id}/".$file->hashName();

        abort_unless(
            Storage::disk($disk)->put($path, $file->get()),
            500,
            'The file could not be stored.'
        );

        $task->attachments()->create([
            'user_id' => $request->user()->id,
            'disk' => $disk,
            'path' => $path,
            'original_name' => mb_substr($file->getClientOriginalName(), -200),
            'size' => $file->getSize(),
        ]);

        return response()->json(['message' => 'File uploaded.'], 201);
    }

    public function show(string $task, string $attachment)
    {
        $file = $this->task($task)->attachments()->findOrFail($attachment);

        return Storage::disk($file->disk)->download($file->path, $file->original_name);
    }

    public function destroy(Request $request, string $task, string $attachment)
    {
        $file = $this->task($task)->attachments()->findOrFail($attachment);
        abort_unless($file->user_id === $request->user()->id, 403);
        $file->delete();

        return response()->json(['message' => 'File deleted.']);
    }

    private function task(string $id): Task
    {
        $task = Task::with('project')->findOrFail($id);
        $this->authorize('view', $task);

        return $task;
    }
}
