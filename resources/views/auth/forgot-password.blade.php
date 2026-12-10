
<x-guest-layout>
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-center" style="color: #172b4d;">
            Forgot Password?
        </h2>

        <p class="text-sm text-center mt-3" style="color: #64748b;">
            {{ __('No problem. Enter your registered email address and we will send you a password reset link.') }}
        </p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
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

        <div class="mt-6">
            <x-primary-button class="w-full justify-center">
                {{ __('Send Reset Link') }}
            </x-primary-button>
        </div>

        <div class="text-center mt-5 text-sm">
            <a href="{{ route('login') }}"
               class="font-semibold"
               style="color: #2563eb; text-decoration: none;">
                Back to Login
            </a>
        </div>
    </form>
</x-guest-layout>
