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
                maxlength="255"
                autofocus
                autocomplete="username"
            />

            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4" x-data="{ showPassword: false }">
            <x-input-label for="password" :value="__('Password')" />

            <div class="relative mt-1">
                <x-text-input
                    id="password"
                    class="block w-full"
                    x-bind:type="showPassword ? 'text' : 'password'"
                    name="password"
                    required
                    autocomplete="current-password"
                />

                <button
                    type="button"
                    x-on:click="showPassword = !showPassword"
                    x-text="showPassword ? 'Hide' : 'Show'"
                    x-bind:aria-label="showPassword ? 'Hide password' : 'Show password'"
                    class="absolute inset-y-0 right-0 flex items-center px-4 text-sm font-medium"
                    style="color: #2563eb; background: transparent; border: none; cursor: pointer;"
                ></button>
            </div>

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
