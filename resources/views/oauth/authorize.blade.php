
@extends('layouts.app')

@section('content')

    <div class="max-w-xl mx-auto py-10">

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-8">

            <div class="text-center mb-8">
                <div class="brand-mark mx-auto mb-4">P</div>

                <h1 class="text-2xl font-bold mb-2">
                    Authorization Request
                </h1>

                <p class="text-gray-500">
                    An application is requesting permission to access your account.
                </p>
            </div>

            <div class="border rounded-lg p-5 mb-6">
                <p class="text-sm text-gray-500 mb-1">
                    Application
                </p>

                <h2 class="text-lg font-semibold">
                    {{ $client->name }}
                </h2>

                <p class="text-sm text-gray-500 mt-3">
                    Signed in as: {{ $user->email }}
                </p>
            </div>

            <div class="mb-8">
                <h3 class="font-semibold mb-3">
                    This application is requesting permission to:
                </h3>

                @if (count($scopes) > 0)
                    <ul class="space-y-3">
                        @foreach ($scopes as $scope)
                            <li class="flex items-start gap-3 text-gray-700">
                                <span class="text-green-600">✓</span>
                                <span>{{ $scope->description }}</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-gray-500 text-sm">
                        No additional scopes were requested.
                    </p>
                @endif
            </div>

            <div class="space-y-3">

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
                        class="w-full px-5 py-3 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700">
                        Authorize Application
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
                        class="w-full px-5 py-3 border border-gray-300 text-gray-700 rounded-lg font-semibold hover:bg-gray-50">
                        Deny
                    </button>

                </form>

            </div>

            <p class="text-xs text-gray-400 text-center mt-6">
                Only authorize applications you trust.
            </p>

        </div>

    </div>

@endsection
