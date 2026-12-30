<?php

namespace App\Http\Controllers;

use App\Services\OAuthApiClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttachmentController extends Controller
{
    public function __construct(private OAuthApiClient $api)
    {
    }

    public function index(Request $request, string $task): JsonResponse
    {
        return $this->list($request, $task);
    }

    public function store(Request $request, string $task): JsonResponse
    {
        $request->validate(['file' => ['required', 'file']], [
            'file.required' => 'Please choose a file.',
            'file.uploaded' => 'This file could not be uploaded. It may be too large.',
        ]);

        $response = $this->api->send(
            $request, 'POST', "tasks/{$task}/attachments", [], [], $request->file('file')
        );

        if ($response->status() === 422) {
            return response()->json($response->json(), 422);
        }

        abort_unless($response->successful(), $response->status());

        return $this->list($request, $task, 'File uploaded.');
    }

    public function show(Request $request, string $task, string $attachment)
    {
        $response = $this->api->send($request, 'GET', "tasks/{$task}/attachments/{$attachment}");

        abort_unless($response->successful(), $response->status());

        $type = $response->header('Content-Type');
        $disposition = $response->header('Content-Disposition');

        // Only PDF and JPG may open in the browser; everything else downloads.
        if ($request->boolean('preview') && in_array($type, ['application/pdf', 'image/jpeg'])) {
            $disposition = preg_replace('/^attachment/', 'inline', $disposition);
        }

        return response($response->body(), 200, [
            'Content-Type' => $type,
            'Content-Disposition' => $disposition,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(Request $request, string $task, string $attachment): JsonResponse
    {
        $response = $this->api->send($request, 'DELETE', "tasks/{$task}/attachments/{$attachment}");

        abort_unless($response->successful(), $response->status());

        return $this->list($request, $task, 'File deleted.');
    }

    private function list(Request $request, string $task, ?string $message = null): JsonResponse
    {
        $response = $this->api->send($request, 'GET', "tasks/{$task}");

        abort_unless($response->successful(), $response->status());

        return response()->json([
            'message' => $message,
            'html' => view('tasks._attachments_list', [
                'taskId' => $task,
                'attachments' => $response->object()->task->attachments ?? [],
            ])->render(),
        ]);
    }
}
