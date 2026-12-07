@props([
    'title' => 'MyLearning LMS',
    'breadcrumbs' => [],
])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — {{ config('app.name', 'MyLearning LMS') }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/katex/katex.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/aos/aos.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ file_exists(public_path('css/app.css')) ? filemtime(public_path('css/app.css')) : time() }}">
    @stack('styles')
</head>
<body>
    @if (session('success'))
        <div class="hidden" data-flash-message="{{ session('success') }}" data-flash-type="success"></div>
    @elseif (session('error'))
        <div class="hidden" data-flash-message="{{ session('error') }}" data-flash-type="error"></div>
    @endif

    <div class="app-shell" data-app-shell>
        <div class="sidebar-backdrop" data-sidebar-backdrop></div>

        <x-sidebar />

        <div class="app-main">
            <x-topbar :breadcrumbs="$breadcrumbs" />

            <main class="app-content" id="main-content">
                @if ($errors->any())
                    <x-alert variant="danger" title="Terdapat kesalahan pada isian formulir:">
                        <ul class="learning-content__list">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </x-alert>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    <script src="{{ asset('vendor/lucide/lucide.min.js') }}" defer></script>
    <script src="{{ asset('vendor/sweetalert2/sweetalert2.all.min.js') }}" defer></script>
    <script src="{{ asset('vendor/aos/aos.js') }}" defer></script>
    <script src="{{ asset('vendor/katex/katex.min.js') }}" defer></script>
    <script src="{{ asset('vendor/katex/mhchem.min.js') }}" defer></script>
    <script src="{{ asset('vendor/katex/auto-render.min.js') }}" defer></script>
    <script src="{{ asset('js/core/http.js') }}" defer></script>
    <script src="{{ asset('js/core/ui.js') }}" defer></script>
    <script src="{{ asset('js/core/icons.js') }}" defer></script>
    <script src="{{ asset('js/core/aos-init.js') }}" defer></script>
    <script src="{{ asset('js/layout/sidebar.js') }}" defer></script>
    <script src="{{ asset('js/layout/topbar.js') }}" defer></script>
    <script src="{{ asset('js/components/data-table.js') }}" defer></script>
    <script src="{{ asset('js/components/dropdown.js') }}?v={{ file_exists(public_path('js/components/dropdown.js')) ? filemtime(public_path('js/components/dropdown.js')) : time() }}" defer></script>
    <script src="{{ asset('js/components/modal.js') }}" defer></script>
    <script src="{{ asset('js/components/tabs.js') }}" defer></script>
    <script src="{{ asset('js/learning/math-render.js') }}" defer></script>
    <script src="{{ asset('js/learning/content-editor.js') }}" defer></script>
    <script src="{{ asset('js/learning/youtube-player.js') }}" defer></script>
    <script src="{{ asset('js/learning/quiz-runner.js') }}" defer></script>
    <script src="{{ asset('js/learning/lesson-progress.js') }}" defer></script>
    @stack('scripts')
</body>
</html>

