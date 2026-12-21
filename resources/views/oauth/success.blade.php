
@extends('layouts.app')

@section('title', 'OAuth Authorization')
@section('oauth-page', true)
@section('content')
<style>
    /* Remove the global container card only on the OAuth success page */
    .container:has(.oauth-page) {
        width: calc(100% - 48px);
        max-width: 1700px;
        margin: 24px auto;
        padding: 0;
        background: transparent;
        border: none;
        border-radius: 0;
        box-shadow: none;
    }
</style>
    <div class="oauth-page w-full">

        <div class="w-full min-h-[560px] bg-white border border-gray-200 rounded-2xl shadow-sm p-6 sm:p-9 lg:p-10">

            {{-- Header and Dashboard Action --}}
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-5 mb-9">

                <div class="flex items-center gap-4">
                    <div class="flex-shrink-0 flex items-center justify-center w-14 h-14 rounded-full bg-green-100 text-green-600 text-3xl font-bold">
                        ✓
                    </div>

                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">
                            Authorization Successful
                        </h1>
                        <p class="text-base text-gray-500 mt-2">
                            Your application has been authorized successfully.
                        </p>
                    </div>
                </div>

               <a href="{{ auth()->user()->role === 'admin'
                    ? route('admin.index')
                    : route('dashboard') }}"
                    class="inline-flex items-center justify-center px-7 py-3.5 bg-blue-600 text-white rounded-lg font-semibold text-base hover:bg-blue-700 transition whitespace-nowrap">
                    Go to Dashboard →
                </a>

            </div>

            {{-- Main Two-Column Layout --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-7 lg:gap-9">

                {{-- LEFT: Authorization Details --}}
                <div class="bg-gray-50 border border-gray-200 rounded-xl p-6 lg:p-7">

                    <h2 class="text-lg font-semibold text-gray-900 mb-6">
                        Authorization Details
                    </h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-7">

                        <div>
                            <p class="text-sm text-gray-500 mb-2">
                                Authorized Client
                            </p>
                            <p class="text-base font-semibold text-gray-900">
                                Project Task OAuth Client
                            </p>
                        </div>

                        <div>
                            <p class="text-sm text-gray-500 mb-2">
                                Authorization Status
                            </p>
                            <p class="text-base font-semibold text-green-600">
                                Authorized
                            </p>
                        </div>

                        <div>
                            <p class="text-sm text-gray-500 mb-2">
                                Authorized At
                            </p>
                            <p class="text-base font-medium text-gray-900">
                                {{ $authorizedAt }}
                            </p>
                        </div>

                        <div>
                            <p class="text-sm text-gray-500 mb-2">
                                Access Token Expires At
                            </p>
                            <p class="text-base font-medium text-gray-900">
                                {{ $expiresAt ?? 'Not available' }}
                            </p>
                        </div>

                    </div>
                </div>

                {{-- RIGHT: Permissions and Token Management --}}
                <div class="flex flex-col justify-between gap-8">

                    {{-- Granted Permissions --}}
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900 mb-5">
                            Granted Permissions
                        </h2>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-7 gap-y-5">

                            @forelse ($scopes as $scope)
                                <div class="flex items-start gap-3 text-base text-gray-700">
                                    <span class="flex-shrink-0 text-green-600 text-lg font-bold">
                                        ✓
                                    </span>
                                    <span>{{ $scope }}</span>
                                </div>
                            @empty
                                <p class="text-base text-gray-500">
                                    No permissions were granted.
                                </p>
                            @endforelse

                        </div>
                    </div>

                    {{-- Token Management --}}
                    <div class="border-t border-gray-200 pt-6">

                        <h2 class="text-lg font-semibold text-gray-900 mb-2">
                            Token Management
                        </h2>

                        <p class="text-sm text-gray-500 mb-5">
                            Manage your application's OAuth access.
                        </p>

                        <div class="flex flex-col sm:flex-row gap-4">

                            <form method="POST" action="{{ route('oauth.refresh') }}" class="flex-1">
                                @csrf

                                <button type="submit"
                                    style="background:#ffffff; color:#1d4ed8; border:1px solid #bfdbfe;"
                                    class="w-full px-5 py-3 rounded-lg text-base font-semibold hover:bg-blue-50 transition">
                                    Refresh Access Token
                                </button>
                            </form>

                            <form method="POST" action="{{ route('oauth.revoke') }}" class="flex-1">
                                @csrf

                                <button type="submit"
                                    onclick="return confirm('Are you sure you want to revoke OAuth access?')"
                                    style="background:#ffffff; color:#dc2626; border:1px solid #fecaca;"
                                    class="w-full px-5 py-3 rounded-lg text-base font-semibold hover:bg-red-50 transition">
                                    Revoke OAuth Access
                                </button>
                            </form>

                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>
@endsection
