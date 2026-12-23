<?php

namespace App\Http\Controllers;

use App\Services\OAuthApiClient;
use Illuminate\Http\Client\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    // API path and web route prefix.
    protected string $type = 'tasks';

    public function __construct(private OAuthApiClient $api)
    {
    }

    public function index(Request $request, string $id): JsonResponse
    {
        return $this->list($request, $id);
    }

    public function store(Request $request, string $id): JsonResponse
    {
        $response = $this->api->send($request, 'POST', "{$this->type}/{$id}/comments", [],
            $request->only('body', 'parent_id'));

        return $this->respond($request, $id, $response);
    }

    public function update(Request $request, string $id, string $comment): JsonResponse
    {
        $response = $this->api->send($request, 'PUT', "{$this->type}/{$id}/comments/{$comment}", [],
            $request->only('body'));

        return $this->respond($request, $id, $response);
    }

    public function destroy(Request $request, string $id, string $comment): JsonResponse
    {
        $response = $this->api->send($request, 'DELETE', "{$this->type}/{$id}/comments/{$comment}");

        return $this->respond($request, $id, $response);
    }

    private function respond(Request $request, string $id, Response $response): JsonResponse
    {
        if ($response->status() === 422) {
            return response()->json($response->json(), 422);
        }

        abort_unless($response->successful(), $response->status());

        return $this->list($request, $id);
    }

    // Return the refreshed comments HTML.
    private function list(Request $request, string $id): JsonResponse
    {
        $response = $this->api->send($request, 'GET', "{$this->type}/{$id}/comments");

        abort_unless($response->successful(), $response->status());

        return response()->json([
            'html' => view('comments._list', [
                'comments' => $response->object()->comments,
                'url' => route("{$this->type}.comments.index", $id),
            ])->render(),
        ]);
    }
}
