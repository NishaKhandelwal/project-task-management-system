
<x-guest-layout>
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-center" style="color: #172b4d;">
            Verify Your Email
        </h2>

        <p class="text-sm mt-3 text-center" style="color: #64748b;">
            {{ __('Thanks for signing up! Before getting started, please verify your email address by clicking the link we sent to your inbox. If you did not receive the email, you can request another one.') }}
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 text-sm font-medium text-center" style="color: #166534;">
            {{ __('A new verification link has been sent to your registered email address.') }}
        </div>
    @endif

    <div class="mt-6 flex flex-col gap-4">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <x-primary-button class="w-full justify-center">
                {{ __('Resend Verification Email') }}
            </x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button
                type="submit"
                class="w-full justify-center"
                style="background: #ffffff; color: #475569; border: 1px solid #e2e8f0;"
            >
                {{ __('Log Out') }}
            </button>
        </form>
    </div>
</x-guest-layout>
