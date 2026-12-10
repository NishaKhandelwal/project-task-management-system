
@extends('layouts.app')

@section('title', 'Profile Settings')

@section('content')

    <div class="mb-8">
        <h1>Profile Settings</h1>
        <p>Manage your account information and security settings.</p>
    </div>

    <div class="space-y-8">

        <!-- Profile Information -->
        <section class="pb-8 border-b border-gray-200">
            @include('profile.partials.update-profile-information-form')
        </section>

        <!-- Update Password -->
        <section class="pb-8 border-b border-gray-200">
            @include('profile.partials.update-password-form')
        </section>

        <!-- Delete Account -->
        <section>
            @include('profile.partials.delete-user-form')
        </section>

    </div>

@endsection
