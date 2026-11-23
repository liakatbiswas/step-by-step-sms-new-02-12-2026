<!DOCTYPE html>
<html lang="en" class="scroll-smooth">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />

    <meta name="description" content="{{ config('app.name') }} — administration dashboard." />

    <!-- App favicon -->
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">


    <!-- title -->
    <title>{{ __($title) }} | {{ config('app.name', 'MyApp') }}</title>

    <script>
        (function() {
            var isDark = false;
            try {
                var stored = localStorage.getItem('theme');
                isDark = stored ? stored === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
            } catch (e) {
                try {
                    isDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                } catch (err) {
                    isDark = false;
                }
            }
            document.documentElement.classList.toggle('dark', isDark);
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body
    class="min-h-screen bg-slate-100 text-slate-700 antialiased transition-colors dark:bg-slate-950 dark:text-slate-300"
    data-page="dashboard" x-data="myApp('dashboard')" :class="{ 'sidebar-collapsed': sidebarCollapsed }"
    @keydown.escape.window="handleEscape()">
    <!-- Sidebar and mobile overlay -->
    <div id="sidebar-overlay" x-cloak x-show="sidebarOpen" @click="closeSidebar()"
        class="fixed inset-0 z-30 bg-slate-900/60 backdrop-blur-sm lg:hidden"></div>


    @include('layouts.app-parts.sidebar')

    <!-- Main content area -->
    <div id="main-wrapper" class="flex min-h-screen flex-col transition-[padding] duration-300 lg:pl-64">

        <!-- Top bar -->
        @include('layouts.app-parts.header')

        <!-- Page content -->
        <main class="flex-1 p-4 sm:p-6">
            @include('layouts.app-parts.breadcrumb')

            {{ $slot }}

        </main>

        <!-- Footer -->
        @include('layouts.app-parts.footer')
    </div>

</body>

</html>
