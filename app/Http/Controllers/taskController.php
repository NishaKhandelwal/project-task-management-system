<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskRequest;
use App\Services\OAuthApiClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Illuminate\Support\Carbon;
class TaskController extends Controller
{
    public function index(Request $request, OAuthApiClient $apiClient): View
    {
        $response = $apiClient->send(
            $request,
            'GET',
            'tasks',
            $request->only('search', 'status', 'project_id', 'page')
        );

        abort_unless($response->successful(), $response->status());

        $data = $response->object();

        $pagination = $data->tasks;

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
        // Fetch the user's projects for the filter dropdown.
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

        return view('tasks.index', compact('tasks', 'projects'));
    }

    public function create(Request $request, OAuthApiClient $apiClient): View
    {
        $response = $apiClient->send(
            $request,
            'GET',
            'projects',
            ['per_page' => 100]
        );

        abort_unless($response->successful(), $response->status());

        $projects = collect($response->object()->projects->data);

        $selectedProjectId = $request->query('project_id');

        return view('tasks.create', compact(
            'projects',
            'selectedProjectId'
        ));
    }

    public function store(
        StoreTaskRequest $request,
        OAuthApiClient $apiClient
    ): RedirectResponse {
        $response = $apiClient->send(
            $request,
            'POST',
            'tasks',
            [],
            $request->validated()
        );

        if ($response->status() === 422) {
            return back()
                ->withErrors($response->json('errors') ?? [])
                ->withInput();
        }

        abort_unless($response->successful(), $response->status());

        $task = $response->object()->task;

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

        return view('tasks.edit', compact('task', 'projects'));
    }

    public function update(
        StoreTaskRequest $request,
        string $task,
        OAuthApiClient $apiClient
    ): RedirectResponse {
        $response = $apiClient->send(
            $request,
            'PUT',
            "tasks/{$task}",
            [],
            $request->validated()
        );

        if ($response->status() === 422) {
            return back()
                ->withErrors($response->json('errors') ?? [])
                ->withInput();
        }

        abort_unless($response->successful(), $response->status());

        return redirect()
            ->route('tasks.show', $task)
            ->with('success', 'Task updated successfully!');
    }

    public function destroy(
        Request $request,
        string $task,
        OAuthApiClient $apiClient
    ): RedirectResponse {
        $response = $apiClient->send(
            $request,
            'DELETE',
            "tasks/{$task}"
        );

        abort_unless($response->successful(), $response->status());

        return redirect()
            ->route('tasks.index')
            ->with('success', 'Task deleted successfully.');
    }
}
