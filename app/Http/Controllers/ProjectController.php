<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProjectRequest;
use App\Services\OAuthApiClient;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(
        Request $request,
        OAuthApiClient $apiClient
    ): View|JsonResponse {
        $response = $apiClient->send(
            $request,
            'GET',
            'projects',
            $request->only('search', 'page')
        );

        abort_unless($response->successful(), $response->status());

        $pagination = $response->object()->projects;

        $projectData = collect($pagination->data)->map(function ($project) {
            $project = (object) $project;

            // Ensure the project ID is a scalar route parameter.
            $project->id = data_get(
                $project,
                'id.id',
                data_get($project, 'id')
            );

            return $project;
        });

        $projects = new LengthAwarePaginator(
            $projectData,
            $pagination->total,
            $pagination->per_page,
            $pagination->current_page,
            [
                'path' => route('projects.index'),
                'query' => $request->query(),
            ]
        );
        $users = [];
        if ($request->user()->role === 'admin') {
            $usersResponse = $apiClient->send(
                $request,
                'GET',
                'admin/users',
                ['for_assignment' => 1]
            );

            abort_unless($usersResponse->successful(), $usersResponse->status());

            $users = $usersResponse->object()->assignable_users;
        }
        // AJAX requests only need the updated list HTML.
        if ($request->expectsJson()) {
            return response()->json([
                'html' => view(
                    'projects._list',
                    compact('projects')
                )->render(),
            ]);
        }

        return view('projects.index', compact('projects', 'users'));
    }

    public function create(): View
    {
        return view('projects.create');
    }

    public function store(
        StoreProjectRequest $request,
        OAuthApiClient $apiClient
    ): RedirectResponse|JsonResponse {
        $response = $apiClient->send(
            $request,
            'POST',
            'projects',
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
                'message' => 'Project created successfully!',
            ]);
        }

        return redirect()
            ->route('projects.index')
            ->with('success', 'Project created successfully!');
    }

    public function show(
        Request $request,
        string $project,
        OAuthApiClient $apiClient
    ): View {
        $response = $apiClient->send(
            $request,
            'GET',
            "projects/{$project}"
        );

        abort_unless($response->successful(), $response->status());

        $project = (object) $response->object()->project;

        return view('projects.show', compact('project'));
    }

    public function edit(
        Request $request,
        string $project,
        OAuthApiClient $apiClient
    ): View {
        $response = $apiClient->send(
            $request,
            'GET',
            "projects/{$project}"
        );

        abort_unless($response->successful(), $response->status());

        $project = (object) $response->object()->project;

        return view('projects.edit', compact('project'));
    }

    public function update(
        StoreProjectRequest $request,
        string $project,
        OAuthApiClient $apiClient
    ): RedirectResponse|JsonResponse {
        $response = $apiClient->send(
            $request,
            'PUT',
            "projects/{$project}",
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
                'message' => 'Project updated successfully!',
            ]);
        }

        return redirect()
            ->route('projects.show', $project)
            ->with('success', 'Project updated successfully!');
    }

    public function destroy(
        Request $request,
        string $project,
        OAuthApiClient $apiClient
    ): RedirectResponse|JsonResponse {
        $response = $apiClient->send(
            $request,
            'DELETE',
            "projects/{$project}"
        );

        if ($response->status() === 422) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $response->json('message'),
                ], 422);
            }

            return redirect()
                ->route('projects.index')
                ->with('error', $response->json('message'));
        }

        abort_unless($response->successful(), $response->status());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Project deleted successfully!',
            ]);
        }

        return redirect()
            ->route('projects.index')
            ->with('success', 'Project deleted successfully!');
    }
}
