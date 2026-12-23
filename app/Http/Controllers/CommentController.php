<?php

namespace App\Http\Controllers;

use App\Services\OAuthApiClient;
use Illuminate\Http\Client\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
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
        $response = $this->api->send($request, 'POST', "tasks/{$task}/comments", [],
            $request->only('body', 'parent_id'));

        return $this->respond($request, $task, $response);
    }

    public function update(Request $request, string $task, string $comment): JsonResponse
    {
        $response = $this->api->send($request, 'PUT', "tasks/{$task}/comments/{$comment}", [],
            $request->only('body'));

        return $this->respond($request, $task, $response);
    }

    public function destroy(Request $request, string $task, string $comment): JsonResponse
    {
        $response = $this->api->send($request, 'DELETE', "tasks/{$task}/comments/{$comment}");

        return $this->respond($request, $task, $response);
    }

    private function respond(Request $request, string $task, Response $response): JsonResponse
    {
        if ($response->status() === 422) {
            return response()->json($response->json(), 422);
        }

        abort_unless($response->successful(), $response->status());

        return $this->list($request, $task);
    }

    // Return the refreshed comments HTML.
    private function list(Request $request, string $task): JsonResponse
    {
        $response = $this->api->send($request, 'GET', "tasks/{$task}/comments");

        abort_unless($response->successful(), $response->status());

        return response()->json([
            'html' => view('comments._list', [
                'comments' => $response->object()->comments,
                'url' => route('tasks.comments.index', $task),
            ])->render(),
        ]);
    }
}
