<x-layouts.app title="Dashboard Admin">
    <div class="space-y-6">
        <x-dashboard.hero role="Admin" :date="$dashboardDate" description="Pantau pendaftaran, layanan dokter, dan persediaan obat dalam satu tempat.">
            <a href="{{ route('pasien.index') }}" class="dashboard-hero-button"><i class="fas fa-users" aria-hidden="true"></i> Kelola Pasien</a>
            <a href="{{ route('dokter.index') }}" class="dashboard-hero-link">Manajemen Dokter <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        </x-dashboard.hero>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-dashboard.stat label="Total Pasien" :value="$stats['patients']" hint="Pasien yang terdaftar di poliklinik" icon="fa-user-group" />
            <x-dashboard.stat label="Dokter Terdaftar" :value="$stats['doctors']" hint="Dokter pada seluruh layanan poli" icon="fa-user-doctor" tone="violet" />
            <x-dashboard.stat label="Kunjungan Hari Ini" :value="$stats['visits_today']" hint="Pendaftaran dengan tanggal kunjungan hari ini" icon="fa-calendar-check" tone="green" />
            <x-dashboard.stat label="Menunggu Hari Ini" :value="$stats['pending_today']" hint="Kunjungan hari ini yang belum diperiksa" icon="fa-clock" tone="amber" />
        </div>

        <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,2fr)_minmax(280px,1fr)]">
            <section class="min-w-0">
                <div class="dashboard-section-heading"><div><h2>Pendaftaran Terbaru</h2><p>Lima pendaftaran terakhir dari seluruh poli.</p></div></div>
                <x-dashboard.registrations :registrations="$recentRegistrations" :admin="true" />
            </section>
            <section class="dashboard-panel">
                <div class="flex items-start justify-between gap-3">
                    <div><h2 class="font-bold text-slate-800">Perhatian Stok Obat</h2><p class="mt-1 text-xs text-slate-500">Obat dengan stok 10 atau kurang.</p></div>
                    <span class="table-status {{ $lowStockCount > 0 ? 'table-status-warning' : 'table-status-success' }}">{{ $lowStockCount }} obat</span>
                </div>
                <div class="mt-4 divide-y divide-slate-100">
                    @forelse ($lowStock as $medicine)
                        <a href="{{ route('obat.edit', $medicine) }}" class="flex items-center justify-between gap-3 py-3">
                            <span class="min-w-0"><span class="block text-sm font-semibold text-slate-700">{{ $medicine->nama_obat }}</span><span class="mt-1 block text-xs text-slate-500">{{ $medicine->kemasan ?: 'Kemasan belum diisi' }}</span></span>
                            <span class="table-status {{ $medicine->stok === 0 ? 'table-status-danger' : 'table-status-warning' }}">{{ $medicine->stok }} tersisa</span>
                        </a>
                    @empty
                        <div class="py-7 text-center"><i class="fas fa-circle-check mb-3 text-2xl text-emerald-600" aria-hidden="true"></i><p class="text-sm text-slate-500">Tidak ada obat dengan stok rendah.</p></div>
                    @endforelse
                </div>
                <a href="{{ route('obat.index') }}" class="mt-3 inline-flex items-center gap-2 text-sm font-semibold text-indigo-700">Kelola Persediaan <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i></a>
            </section>
        </div>

        <section>
            <div class="dashboard-section-heading"><div><h2>Akses Cepat</h2><p>Langsung ke pengelolaan data utama.</p></div></div>
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <x-dashboard.shortcut :href="route('polis.index')" icon="fa-hospital" title="Manajemen Poli" :description="$poliCount.' poli terdaftar'" />
                <x-dashboard.shortcut :href="route('dokter.index')" icon="fa-user-doctor" title="Manajemen Dokter" description="Data dokter dan penempatan poli" />
                <x-dashboard.shortcut :href="route('pasien.index')" icon="fa-address-card" title="Manajemen Pasien" description="Data pasien dan rekam medis" />
                <x-dashboard.shortcut :href="route('obat.index')" icon="fa-pills" title="Manajemen Obat" description="Harga, stok, dan export data" />
            </div>
        </section>
    </div>
</x-layouts.app>
