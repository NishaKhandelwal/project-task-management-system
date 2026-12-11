@extends('layouts.app')

@section('title', 'OAuth Authorization')

@section('content')
    <div class="max-w-2xl mx-auto py-10 px-4">

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-8">

            {{-- Success Header --}}
            <div class="text-center mb-8">
                <div class="text-5xl text-green-600 mb-4">
                    ✓
                </div>

                <h1 class="text-2xl font-bold mb-2">
                    Authorization Successful
                </h1>

                <p class="text-gray-500">
                    Your application has successfully completed
                    the OAuth2 Authorization Code flow.
                </p>
            </div>

            {{-- Authorization Details --}}
            <div class="border rounded-lg p-5 mb-6">
                <h2 class="font-semibold mb-4">
                    Authorization Details
                </h2>

                <div class="space-y-4 text-sm">
                    <div>
                        <p class="text-gray-500">Client</p>
                        <p class="font-medium">
                            Project Task OAuth Client
                        </p>
                    </div>

                    <div>
                        <p class="text-gray-500">Authorization Status</p>
                        <p class="font-medium text-green-600">
                            Authorized
                        </p>
                    </div>

                    <div>
                        <p class="text-gray-500">Authorized At</p>
                        <p class="font-medium">
                            {{ $authorizedAt }}
                        </p>
                    </div>

                    <div>
                        <p class="text-gray-500">Access Token Expires At</p>
                        <p class="font-medium">
                            {{ $expiresAt ?? 'Not available' }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Granted Permissions --}}
            <div class="border rounded-lg p-5 mb-8">
                <h2 class="font-semibold mb-4">
                    Granted Permissions
                </h2>

                <ul class="space-y-3">
                    @foreach ($scopes as $scope)
                        <li class="flex items-center gap-3 text-gray-700">
                            <span class="text-green-600">✓</span>
                            {{ $scope }}
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Token Management --}}
            <div class="mb-6">
                <h2 class="font-semibold mb-3">
                    Token Management
                </h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <form method="POST" action="{{ route('oauth.refresh') }}">
                        @csrf

                        <button type="submit"
                            class="w-full px-5 py-3 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700">
                            Refresh Access Token
                        </button>
                    </form>

                    <form method="POST" action="{{ route('oauth.revoke') }}">
                        @csrf

                        <button type="submit"
                            onclick="return confirm('Are you sure you want to revoke OAuth access?')"
                            class="w-full px-5 py-3 border border-white-300 text-white-700 rounded-lg font-semibold hover:bg-white-50">
                            Revoke OAuth Access
                        </button>
                    </form>
                </div>
            </div>

            {{-- Navigation --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <a href="{{ route('dashboard') }}"
                    class="text-center px-5 py-3 border border-gray-300 text-gray-700 rounded-lg font-semibold hover:bg-gray-50">
                    Back to Dashboard
                </a>

                <a href="{{ route('oauth.start') }}"
                    class="text-center px-5 py-3 border border-gray-300 text-gray-700 rounded-lg font-semibold hover:bg-gray-50">
                    Authorize Again
                </a>
            </div>

        </div>
    </div>
@endsection
