<x-app-layout>
    @hasSection('breadcrumb')
        <x-slot name="breadcrumb">@yield('breadcrumb')</x-slot>
    @endif

    @yield('content')
</x-app-layout>
