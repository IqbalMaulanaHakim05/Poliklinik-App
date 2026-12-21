<x-layouts.app title="Dashboard Pasien">
    <div class="space-y-6">
        <x-dashboard.hero role="Pasien" :date="$dashboardDate" description="Daftar kunjungan, pantau jadwal pemeriksaan, dan lihat hasil layanan Anda.">
            <a href="{{ route('pasien.daftar') }}" class="dashboard-hero-button"><i class="fas fa-plus" aria-hidden="true"></i> Daftar Poli</a>
            <a href="{{ route('pasien.riwayat.index') }}" class="dashboard-hero-link">Lihat Riwayat Saya <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        </x-dashboard.hero>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-dashboard.stat label="Total Pendaftaran" :value="$stats['registrations']" hint="Seluruh pendaftaran poli Anda" icon="fa-clipboard-list" />
            <x-dashboard.stat label="Belum Diperiksa" :value="$stats['pending']" hint="Pendaftaran yang belum memiliki hasil" icon="fa-clock" tone="amber" />
            <x-dashboard.stat label="Selesai Diperiksa" :value="$stats['completed']" hint="Hasil pemeriksaan tersedia di riwayat" icon="fa-circle-check" tone="green" />
            <x-dashboard.stat label="Kunjungan Mendatang" :value="$stats['upcoming']" hint="Mulai hari ini, belum diperiksa" icon="fa-calendar-days" tone="violet" />
        </div>

        <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,2fr)_minmax(280px,1fr)]">
            <section class="min-w-0">
                <div class="dashboard-section-heading"><div><h2>Pendaftaran Terbaru</h2><p>Lima pendaftaran terakhir milik Anda.</p></div><a href="{{ route('pasien.riwayat.index') }}">Lihat Semua <i class="fas fa-arrow-right" aria-hidden="true"></i></a></div>
                <x-dashboard.registrations :registrations="$recentRegistrations" />
            </section>

            <div class="space-y-5">
                <section class="dashboard-panel">
                    <div class="mb-4 flex items-center gap-3"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-700"><i class="fas fa-calendar-check" aria-hidden="true"></i></span><h2 class="font-bold text-slate-800">Kunjungan Terdekat</h2></div>
                    @if ($nextVisit)
                        <p class="text-xl font-bold text-slate-800">{{ $nextVisit->jadwalPeriksa?->dokter?->poli?->nama_poli ?? 'Poli belum tersedia' }}</p>
                        <p class="mt-1 text-sm text-slate-500">{{ $nextVisit->jadwalPeriksa?->dokter?->nama ?? 'Dokter belum tersedia' }}</p>
                        <div class="mt-5 space-y-3 text-sm text-slate-600">
                            <p><i class="fas fa-calendar-day mr-2 text-indigo-600" aria-hidden="true"></i>{{ $nextVisit->tanggal_kunjungan->locale('id')->translatedFormat('l, d F Y') }}</p>
                            <p><i class="fas fa-clock mr-2 text-indigo-600" aria-hidden="true"></i>{{ substr($nextVisit->jadwalPeriksa?->jam_mulai ?? '', 0, 5) }} - {{ substr($nextVisit->jadwalPeriksa?->jam_selesai ?? '', 0, 5) }}</p>
                        </div>
                        <div class="mt-5 flex items-center justify-between rounded-xl bg-indigo-50 p-4"><span class="text-sm text-indigo-800">Nomor antrean</span><span class="text-2xl font-bold text-indigo-800">{{ $nextVisit->no_antrian }}</span></div>
                    @else
                        <p class="text-sm leading-relaxed text-slate-500">Belum ada kunjungan mendatang. Pilih poli dan jadwal dokter untuk membuat pendaftaran.</p>
                        <a href="{{ route('pasien.daftar') }}" class="table-button table-button-primary mt-5">Daftar Kunjungan</a>
                    @endif
                </section>
                <section class="dashboard-panel">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Nomor Rekam Medis</p>
                    <p class="mt-3 break-all font-mono text-xl font-bold tracking-wide text-indigo-800">{{ $user->no_rm }}</p>
                    <p class="mt-2 text-xs leading-relaxed text-slate-500">Nomor identitas Anda untuk layanan poliklinik.</p>
                </section>
            </div>
        </div>

        <section>
            <div class="dashboard-section-heading"><div><h2>Akses Cepat</h2><p>Semua kebutuhan kunjungan Anda.</p></div></div>
            <div class="grid gap-3 md:grid-cols-3">
                <x-dashboard.shortcut :href="route('pasien.daftar')" icon="fa-hospital" title="Pendaftaran Poli" description="Pilih poli, dokter, dan tanggal kunjungan" />
                <x-dashboard.shortcut :href="route('pasien.riwayat.index')" icon="fa-file-medical" title="Riwayat Saya" description="Catatan dokter, resep, dan biaya" />
                <x-dashboard.shortcut :href="route('profile.edit')" icon="fa-user-lock" title="Profil Saya" description="Informasi akun dan ganti password" />
            </div>
        </section>
    </div>
</x-layouts.app>
