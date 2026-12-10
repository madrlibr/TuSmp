<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">
            {{ __('Profile') }}
        </h1>
    </x-slot>

    <div class="space-y-4">
        <div class="rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80 sm:p-6">
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div id="settings-password" class="rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80 sm:p-6">
            <div class="max-w-xl">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        <div class="rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80 sm:p-6">
            <div class="max-w-xl">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</x-app-layout>
