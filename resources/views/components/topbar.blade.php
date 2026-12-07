@props([
    'breadcrumbs' => [],
])
@php
    $user = auth()->user();
    $notifications = $user ? $user->portalNotifications()->limit(5)->get() : collect();
    $unreadCount = $user ? $user->portalNotifications()->whereNull('read_at')->count() : 0;
@endphp

<header class="topbar">
    <div class="topbar__left">
        <button type="button" class="topbar__toggle" data-sidebar-toggle aria-label="Toggle Sidebar">
            <i data-lucide="panel-left" class="btn__icon"></i>
        </button>

        <x-breadcrumb :items="$breadcrumbs" />
    </div>

    <div class="topbar__right">
        @if ($user)
            <div class="topbar__search" data-global-search="{{ route('global.search') }}">
                <form method="GET" action="{{ route('global.search') }}" class="topbar__search-form">
                    <i data-lucide="search" class="topbar__search-icon"></i>
                    <input
                        type="search"
                        name="q"
                        class="topbar__search-input"
                        placeholder="Cari materi... (Ctrl+K)"
                        autocomplete="off"
                        data-global-search-input
                    >
                    <kbd class="topbar__search-kbd">Ctrl K</kbd>
                </form>
                <div class="topbar__search-dropdown hidden" data-global-search-results></div>
            </div>

            <div class="topbar__academic-pill" title="Peran Pengguna Aktif">
                <i data-lucide="sparkles" class="btn__icon"></i>
                <span>{{ $user->role?->name ?? 'Learning Workspace' }}</span>
            </div>
        @endif

        @if ($user)
            <div class="dropdown">
                <button type="button" class="topbar__toggle" data-dropdown-toggle aria-label="Notifikasi">
                    <i data-lucide="bell" class="btn__icon"></i>
                    @if ($unreadCount > 0)
                        <span class="badge badge--primary">{{ $unreadCount }}</span>
                    @endif
                </button>
                <div class="dropdown__menu">
                    <div class="dropdown__header">Notifikasi Akademik ({{ $unreadCount }} Baru)</div>
                    @forelse ($notifications as $notif)
                        <a href="{{ $notif->action_url ?: '#' }}"
                           class="dropdown__item"
                           data-notification-read="{{ route('notifications.read', $notif->id) }}">
                            <div>
                                <div class="font-semibold">{{ $notif->title }}</div>
                                <div class="text-caption text-muted">{{ $notif->body }}</div>
                            </div>
                        </a>
                    @empty
                        <div class="dropdown__item text-muted">Belum ada notifikasi baru.</div>
                    @endforelse
                </div>
            </div>

            <div class="dropdown">
                <button type="button" class="btn btn--secondary btn--sm" data-dropdown-toggle>
                    <x-avatar :name="$user->name" size="sm" />
                    <span class="hidden md:inline">{{ $user->name }}</span>
                    <i data-lucide="chevron-down" class="btn__icon"></i>
                </button>
                <div class="dropdown__menu">
                    <div class="dropdown__header">{{ $user->email }}</div>
                    <a href="{{ route('profile.edit') }}" class="dropdown__item">
                        <i data-lucide="user-cog" class="btn__icon"></i>
                        <span>Profil & Keamanan</span>
                    </a>
                    <form
                        method="POST"
                        action="{{ route('logout') }}"
                        data-confirm="Apakah Anda yakin ingin keluar dari sesi aplikasi?"
                        data-confirm-title="Konfirmasi Keluar"
                        data-confirm-ok="Ya, Keluar"
                    >
                        @csrf
                        <button type="submit" class="dropdown__item">
                            <i data-lucide="log-out" class="btn__icon"></i>
                            <span>Keluar Aplikasi</span>
                        </button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</header>

