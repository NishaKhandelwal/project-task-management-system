
<x-guest-layout>
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-center" style="color: #172b4d;">
            Welcome Back
        </h2>

        <p class="text-sm text-center mt-2" style="color: #64748b;">
            Log in to manage your projects and tasks.
        </p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email Address')" />

            <x-text-input
                id="email"
                class="block mt-1 w-full"
                type="email"
                name="email"
                :value="old('email')"
                required
                autofocus
                autocomplete="username"
            />

            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input
                id="password"
                class="block mt-1 w-full"
                type="password"
                name="password"
                required
                autocomplete="current-password"
            />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input
                    id="remember_me"
                    type="checkbox"
                    name="remember"
                    class="rounded border-gray-300"
                    style="width: auto; margin: 0;"
                >

                <span class="ms-2 text-sm" style="color: #64748b;">
                    {{ __('Remember me') }}
                </span>
            </label>
        </div>

        <div class="mt-6">
            <x-primary-button class="w-full justify-center">
                {{ __('Log In') }}
            </x-primary-button>
        </div>

        <div class="text-center mt-5 text-sm">
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}"
                   style="color: #2563eb; text-decoration: none;">
                    {{ __('Forgot your password?') }}
                </a>
            @endif
        </div>

        <div class="text-center mt-5 text-sm">
            <span style="color: #64748b;">Don't have an account?</span>

            <a href="{{ route('register') }}"
               class="font-semibold"
               style="color: #2563eb; text-decoration: none;">
                Register
            </a>
        </div>
    </form>
</x-guest-layout>
