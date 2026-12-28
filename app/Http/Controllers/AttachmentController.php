<?php

namespace App\Http\Controllers;

use App\Services\OAuthApiClient;
use Illuminate\Http\Request;

class AttachmentController extends Controller
{
    public function __construct(private OAuthApiClient $api)
    {
    }

    public function store(Request $request, string $task)
    {
        $request->validate(['file' => ['required', 'file']]);

        $response = $this->api->send(
            $request, 'POST', "tasks/{$task}/attachments", [], [], $request->file('file')
        );

        if ($response->status() === 422) {
            return back()->withErrors($response->json('errors') ?? []);
        }

        abort_unless($response->successful(), $response->status());

        return back()->with('success', 'File uploaded.');
    }

    public function show(Request $request, string $task, string $attachment)
    {
        $response = $this->api->send($request, 'GET', "tasks/{$task}/attachments/{$attachment}");

        abort_unless($response->successful(), $response->status());

        return response($response->body(), 200, [
            'Content-Type' => $response->header('Content-Type'),
            'Content-Disposition' => $response->header('Content-Disposition'),
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(Request $request, string $task, string $attachment)
    {
        $response = $this->api->send($request, 'DELETE', "tasks/{$task}/attachments/{$attachment}");

        abort_unless($response->successful(), $response->status());

        return back()->with('success', 'File deleted.');
    }
}