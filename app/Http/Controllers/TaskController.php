<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskRequest;
use App\Services\OAuthApiClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Illuminate\Support\Carbon;

class TaskController extends Controller
{
    public function index(
        Request $request,
        OAuthApiClient $apiClient
    ): View|JsonResponse {
        $response = $apiClient->send(
            $request,
            'GET',
            'tasks',
            $request->only('search', 'status', 'project_id', 'page')
        );

        abort_unless($response->successful(), $response->status());

        $pagination = $response->object()->tasks;

        $tasks = new LengthAwarePaginator(
            collect($pagination->data),
            $pagination->total,
            $pagination->per_page,
            $pagination->current_page,
            [
                'path' => route('tasks.index'),
                'query' => $request->query(),
            ]
        );

        $tasks->getCollection()->transform(function ($task) {
            $task->due_date = $task->due_date
                ? Carbon::parse($task->due_date)
                : null;

            return $task;
        });

        // AJAX requests only need the task list.
        // Do not fetch projects for the filter dropdown again.
        if ($request->expectsJson()) {
            return response()->json([
                'html' => view(
                    'tasks._list',
                    compact('tasks')
                )->render(),
            ]);
        }

        // Fetch projects for the filter dropdown on a full page load.
        $projectsResponse = $apiClient->send(
            $request,
            'GET',
            'projects',
            ['per_page' => 100]
        );

        abort_unless(
            $projectsResponse->successful(),
            $projectsResponse->status()
        );
        $projects = collect($projectsResponse->object()->projects->data);

        $users = $this->assignableUsers($request, $apiClient);

        $filterProjects = collect($response->object()->filter_projects ?? $projects);

        return view('tasks.index', compact(
            'filterProjects',
            'tasks',
            'projects',
            'users'
        ));

        
    }

    private function assignableUsers(Request $request, OAuthApiClient $apiClient)
    {
        return rescue(fn () => collect(
            $apiClient->send($request, 'GET', 'assignable-users')->object()->assignable_users ?? []
        ), collect(), false);
    }

    public function newAssignments(Request $request, OAuthApiClient $apiClient): JsonResponse
    {
        $response = $apiClient->send($request, 'POST', 'tasks/new-assignments');

        abort_unless($response->successful(), $response->status());

        return response()->json($response->json());
    }

    public function create(
        Request $request,
        OAuthApiClient $apiClient
    ): View {
        $response = $apiClient->send(
            $request,
            'GET',
            'projects',
            ['per_page' => 100]
        );

        abort_unless($response->successful(), $response->status());

        $projects = collect($response->object()->projects->data);

        $selectedProjectId = $request->query('project_id');

        $users = $this->assignableUsers($request, $apiClient);

        return view('tasks.create', compact(
            'users',
            'projects',
            'selectedProjectId'
        ));
    }

    public function store(
        StoreTaskRequest $request,
        OAuthApiClient $apiClient
    ): RedirectResponse|JsonResponse {
        $response = $apiClient->send(
            $request,
            'POST',
            'tasks',
            [],
            $request->validated()
        );

        if ($response->status() === 422) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $response->json('message'),
                    'errors' => $response->json('errors') ?? [],
                ], 422);
            }

            return back()
                ->withErrors($response->json('errors') ?? [])
                ->withInput();
        }

        abort_unless($response->successful(), $response->status());

        $task = $response->object()->task;

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Task created successfully!',
            ]);
        }

        return redirect()
            ->route('projects.show', $task->project_id)
            ->with('success', 'Task created successfully!');
    }

    public function show(
        Request $request,
        string $task,
        OAuthApiClient $apiClient
    ): View {
        $response = $apiClient->send(
            $request,
            'GET',
            "tasks/{$task}"
        );

        abort_unless($response->successful(), $response->status());

        $task = (object) $response->object()->task;

        $task->due_date = $task->due_date
            ? Carbon::parse($task->due_date)
            : null;

        $task->created_at = Carbon::parse($task->created_at);
        $task->updated_at = Carbon::parse($task->updated_at);

        return view('tasks.show', compact('task'));
    }

    public function edit(
        Request $request,
        string $task,
        OAuthApiClient $apiClient
    ): View {
        $response = $apiClient->send(
            $request,
            'GET',
            "tasks/{$task}"
        );

        abort_unless($response->successful(), $response->status());

        $task = (object) $response->object()->task;

        $task->due_date = $task->due_date
            ? Carbon::parse($task->due_date)
            : null;

        $projectsResponse = $apiClient->send(
            $request,
            'GET',
            'projects',
            ['per_page' => 100]
        );

        abort_unless(
            $projectsResponse->successful(),
            $projectsResponse->status()
        );

        $projects = collect($projectsResponse->object()->projects->data);

        abort_unless($request->user()->role === 'admin'
            || $request->user()->id === ($task->project->user_id ?? null), 403);

        $users = $this->assignableUsers($request, $apiClient);

        return view('tasks.edit', compact('task', 'projects', 'users'));
    }

    public function update(
        StoreTaskRequest $request,
        string $task,
        OAuthApiClient $apiClient
    ): RedirectResponse|JsonResponse {
        $response = $apiClient->send(
            $request,
            'PUT',
            "tasks/{$task}",
            [],
            $request->validated()
        );

        if ($response->status() === 422) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $response->json('message'),
                    'errors' => $response->json('errors') ?? [],
                ], 422);
            }

            return back()
                ->withErrors($response->json('errors') ?? [])
                ->withInput();
        }

        abort_unless($response->successful(), $response->status());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Task updated successfully!',
            ]);
        }

        return redirect()
            ->route('tasks.show', $task)
            ->with('success', 'Task updated successfully!');
    }

    public function destroy(
        Request $request,
        string $task,
        OAuthApiClient $apiClient
    ): RedirectResponse|JsonResponse {
        $response = $apiClient->send(
            $request,
            'DELETE',
            "tasks/{$task}"
        );

        abort_unless($response->successful(), $response->status());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Task deleted successfully.',
            ]);
        }

        return redirect()
            ->route('tasks.index')
            ->with('success', 'Task deleted successfully.');
    }
}
