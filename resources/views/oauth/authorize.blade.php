
@extends('layouts.app')

@section('title', 'OAuth Authorization')
@section('oauth-page', true)

@section('content')

<style>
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

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 lg:p-8">

        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5">

            <div class="flex items-center gap-4">

                <div>
                    <h1 class="text-2xl font-bold text-gray-900 mb-1">
                        Authorization Request
                    </h1>

                    <p class="text-sm text-gray-500">
                        An application is requesting permission to access your account.
                    </p>
                </div>

            </div>

            <span class="inline-flex items-center px-4 py-2 rounded-lg bg-blue-50 text-blue-700 text-sm font-semibold">
                OAuth Permission Request
            </span>

        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

            {{-- Left Column: Application Details --}}
            <div class="flex flex-col gap-4">

                <div class="bg-gray-50 border border-gray-200 rounded-lg p-5">

                    <h2 class="text-base font-semibold text-gray-900 mb-4">
                        Application Details
                    </h2>

                    <div class="mb-4">

                        <p class="text-sm text-gray-500 mb-1">
                            Application
                        </p>

                        <p class="text-lg font-semibold text-gray-900">
                            {{ $client->name }}
                        </p>

                    </div>

                    <div class="pt-3 border-t border-gray-200">

                        <p class="text-sm text-gray-500 mb-1">
                            Signed in as
                        </p>

                        <p class="text-base font-medium text-gray-900">
                            {{ $user->email }}
                        </p>

                    </div>

                </div>

                {{-- Security Information --}}
                <div class="bg-blue-50 border border-blue-100 rounded-lg p-5">

                    <div class="flex items-start gap-3">

                        <span class="text-blue-600 text-lg">
                            ⓘ
                        </span>

                        <div>

                            <h3 class="text-sm font-semibold text-blue-900 mb-1">
                                Before you authorize
                            </h3>

                            <p class="text-sm text-blue-800 leading-relaxed">
                                Review the permissions requested by this application.
                                Only authorize applications you trust.
                            </p>

                        </div>

                    </div>

                </div>

            </div>

            {{-- Right Column: Permissions and Actions --}}
            <div class="flex flex-col">

                <div class="border border-gray-200 rounded-lg p-5">

                    <h2 class="text-base font-semibold text-gray-900 mb-4">
                        This application is requesting permission to:
                    </h2>

                    @if (count($scopes) > 0)

                        <ul class="space-y-3">

                            @foreach ($scopes as $scope)

                                <li class="flex items-start gap-3 text-sm text-gray-700">

                                    <span class="text-green-600 font-bold text-base flex-shrink-0">
                                        ✓
                                    </span>

                                    <span class="leading-relaxed">
                                        {{ $scope->description }}
                                    </span>

                                </li>

                            @endforeach

                        </ul>

                    @else

                        <p class="text-sm text-gray-500">
                            No additional scopes were requested.
                        </p>

                    @endif

                </div>

                {{-- Authorization Actions --}}
                <div class="mt-4 space-y-3">

                    <form method="POST"
                        action="{{ route('passport.authorizations.approve') }}">

                        @csrf

                        <input type="hidden" name="state"
                            value="{{ $request->input('state') }}">

                        <input type="hidden" name="client_id"
                            value="{{ $client->id }}">

                        <input type="hidden" name="auth_token"
                            value="{{ $authToken }}">

                        <button type="submit"
                            class="w-full px-5 py-3 bg-blue-600 text-white rounded-lg font-semibold text-sm hover:bg-blue-700 transition">

                            ✓ &nbsp; Authorize Application

                        </button>

                    </form>

                    <form method="POST"
                        action="{{ route('passport.authorizations.deny') }}">

                        @csrf
                        @method('DELETE')

                        <input type="hidden" name="state"
                            value="{{ $request->input('state') }}">

                        <input type="hidden" name="client_id"
                            value="{{ $client->id }}">

                        <input type="hidden" name="auth_token"
                            value="{{ $authToken }}">

                        <button type="submit"
                            onclick="return confirm('Are you sure you want to deny this authorization request?')"
                            class="w-full px-5 py-3 bg-white border border-gray-300 text-gray-700 rounded-lg font-semibold text-sm hover:bg-gray-100 transition">

                            Deny Authorization

                        </button>

                    </form>

                </div>

            </div>

        </div>

        {{-- Footer --}}
        <div class="mt-5 pt-4 border-t border-gray-200 text-center">

            <p class="text-xs text-gray-500">
                Your account permissions will only be granted after you authorize this application.
            </p>

        </div>

    </div>

</div>

@endsection
