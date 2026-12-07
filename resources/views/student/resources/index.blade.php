<x-app-shell title="Pustaka Modul & Rumus Cepat" :breadcrumbs="[['label' => 'Pelajar', 'url' => route('student.dashboard')], ['label' => 'Pustaka Modul & Rumus']]">
    <x-page-header
        eyebrow="LEMBAR PANDUAN & MODUL REFERENSI"
        title="Pustaka Rumus Cepat & Ringkasan Modul"
        description="Akses lembar ringkasan formula Matematika, Fisika, Kimia, serta panduan aksara Jawa secara instan untuk menunjang pengerjaan materi, tugas, dan latihan soal."
    >
        <x-slot:actions>
            <x-button type="button" variant="secondary" icon="printer" onclick="window.print()">
                Cetak Lembar Rumus
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="tabs" data-tabs>
        <div class="tabs__nav mb-6">
            <button type="button" class="tabs__tab tabs__tab--active" data-tab-target="math">
                <i data-lucide="binary" class="tabs__icon"></i>
                <span>Matematika</span>
            </button>
            <button type="button" class="tabs__tab" data-tab-target="physics">
                <i data-lucide="zap" class="tabs__icon"></i>
                <span>Fisika</span>
            </button>
            <button type="button" class="tabs__tab" data-tab-target="chemistry">
                <i data-lucide="flask-conical" class="tabs__icon"></i>
                <span>Kimia</span>
            </button>
            <button type="button" class="tabs__tab" data-tab-target="javanese">
                <i data-lucide="languages" class="tabs__icon"></i>
                <span>Bahasa Jawa</span>
            </button>
        </div>

        {{-- TAB 1: MATEMATIKA --}}
        <div data-tab-panel="math" class="tabs__panel tabs__panel--active">
            <x-section :title="$resources['mathematics']['title']" :subtitle="$resources['mathematics']['description']">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($resources['mathematics']['items'] as $item)
                        <div class="resource-cheat-card">
                            <div>
                                <div class="flex items-center justify-between mb-3">
                                    <x-badge variant="primary">{{ $item['category'] }}</x-badge>
                                </div>
                                <h4 class="font-bold text-text mb-3">{{ $item['name'] }}</h4>
                                <div class="resource-cheat-card__formula-box">
                                    \[{{ $item['formula'] }}\]
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-section>
        </div>

        {{-- TAB 2: FISIKA --}}
        <div data-tab-panel="physics" class="tabs__panel">
            <x-section :title="$resources['physics']['title']" :subtitle="$resources['physics']['description']">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($resources['physics']['items'] as $item)
                        <div class="resource-cheat-card">
                            <div>
                                <div class="flex items-center justify-between mb-3">
                                    <x-badge variant="info">{{ $item['category'] }}</x-badge>
                                </div>
                                <h4 class="font-bold text-text mb-3">{{ $item['name'] }}</h4>
                                <div class="resource-cheat-card__formula-box">
                                    \[{{ $item['formula'] }}\]
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-section>
        </div>

        {{-- TAB 3: KIMIA --}}
        <div data-tab-panel="chemistry" class="tabs__panel">
            <x-section :title="$resources['chemistry']['title']" :subtitle="$resources['chemistry']['description']">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($resources['chemistry']['items'] as $item)
                        <div class="resource-cheat-card">
                            <div>
                                <div class="flex items-center justify-between mb-3">
                                    <x-badge variant="warning">{{ $item['category'] }}</x-badge>
                                </div>
                                <h4 class="font-bold text-text mb-3">{{ $item['name'] }}</h4>
                                <div class="resource-cheat-card__formula-box">
                                    \[{{ $item['formula'] }}\]
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-section>
        </div>

        {{-- TAB 4: BAHASA JAWA --}}
        <div data-tab-panel="javanese" class="tabs__panel">
            <x-section :title="$resources['javanese']['title']" :subtitle="$resources['javanese']['description']">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @foreach ($resources['javanese']['items'] as $item)
                        <div class="resource-cheat-card">
                            <div>
                                <div class="flex items-center justify-between mb-3">
                                    <x-badge variant="success">{{ $item['category'] }}</x-badge>
                                </div>
                                <h4 class="font-bold text-text mb-2">{{ $item['name'] }}</h4>
                                <div class="resource-cheat-card__javanese-box">
                                    <div class="learning-javanese text-2xl font-semibold text-text tracking-wider py-2">
                                        {{ $item['text'] }}
                                    </div>
                                    <div class="text-caption text-muted mt-2 border-t border-border pt-2">
                                        {{ $item['latin'] }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-section>
        </div>
    </div>
</x-app-shell>

