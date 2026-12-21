<x-layouts.app title="Dashboard Dokter">
    <div class="space-y-6">
        <x-dashboard.hero role="Dokter" :date="$dashboardDate" description="Lihat agenda kunjungan, periksa pasien, dan kelola jadwal praktik Anda.">
            <a href="{{ route('periksa-pasien.index') }}" class="dashboard-hero-button"><i class="fas fa-stethoscope" aria-hidden="true"></i> Periksa Pasien</a>
            <a href="{{ route('jadwal-periksa.index') }}" class="dashboard-hero-link">Atur Jadwal Praktik <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        </x-dashboard.hero>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-dashboard.stat label="Kunjungan Hari Ini" :value="$stats['visits_today']" hint="Pasien yang terjadwal pada akun Anda" icon="fa-calendar-check" />
            <x-dashboard.stat label="Menunggu Pemeriksaan" :value="$stats['pending_today']" hint="Dari kunjungan yang dijadwalkan hari ini" icon="fa-clock" tone="amber" />
            <x-dashboard.stat label="Sudah Diperiksa" :value="$stats['completed_today']" hint="Dari kunjungan yang dijadwalkan hari ini" icon="fa-circle-check" tone="green" />
            <x-dashboard.stat label="Jadwal Praktik" :value="$stats['schedules']" hint="Jadwal mingguan yang Anda miliki" icon="fa-calendar-days" tone="violet" />
        </div>

        <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,2fr)_minmax(280px,1fr)]">
            <section class="min-w-0">
                <div class="dashboard-section-heading"><div><h2>Antrean Hari Ini</h2><p>Lima kunjungan pertama, diurutkan per jadwal dan antrean.</p></div><a href="{{ route('periksa-pasien.index') }}">Lihat Semua <i class="fas fa-arrow-right" aria-hidden="true"></i></a></div>
                <x-data-table label="Antrean hari ini">
                    <x-slot:head><tr><th scope="col">Pasien</th><th scope="col">Jam Praktik</th><th scope="col" class="table-number">Antrean</th><th scope="col">Status</th><th scope="col" class="table-cell-actions">Aksi</th></tr></x-slot:head>
                    @forelse ($queue as $registration)
                        <tr>
                            <td class="table-primary">{{ $registration->pasien?->nama ?? '-' }}</td>
                            <td class="table-nowrap">{{ substr($registration->jadwalPeriksa?->jam_mulai ?? '', 0, 5) }} - {{ substr($registration->jadwalPeriksa?->jam_selesai ?? '', 0, 5) }}</td>
                            <td class="table-number">{{ $registration->no_antrian }}</td>
                            <td><span class="table-status {{ $registration->periksas_exists ? 'table-status-success' : 'table-status-warning' }}">{{ $registration->periksas_exists ? 'Sudah Diperiksa' : 'Menunggu' }}</span></td>
                            <td class="table-cell-actions">
                                @if ($registration->periksas_exists)
                                    <a href="{{ route('riwayat-pasien.show', $registration->pemeriksaanTerakhir->id) }}" class="table-action table-action-primary">Detail</a>
                                @else
                                    <a href="{{ route('periksa-pasien.create', $registration->id) }}" class="table-action table-action-primary">Periksa</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <x-table-empty :columns="5" message="Belum ada kunjungan terjadwal hari ini." />
                    @endforelse
                </x-data-table>
            </section>

            <section class="dashboard-panel">
                <h2 class="font-bold text-slate-800">Jadwal Praktik Anda</h2>
                <p class="mt-1 text-xs text-slate-500">Hari dan jam layanan mingguan.</p>
                <div class="mt-4 divide-y divide-slate-100">
                    @forelse ($schedules as $schedule)
                        <div class="flex items-center justify-between gap-3 py-3">
                            <span class="text-sm font-semibold text-slate-700">{{ $schedule->hari }}</span>
                            <span class="table-status table-status-info">{{ substr($schedule->jam_mulai, 0, 5) }} - {{ substr($schedule->jam_selesai, 0, 5) }}</span>
                        </div>
                    @empty
                        <p class="py-6 text-sm text-slate-500">Belum ada jadwal praktik. Tambahkan jadwal agar pasien dapat mendaftar.</p>
                    @endforelse
                </div>
                <a href="{{ route('jadwal-periksa.index') }}" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-indigo-700">Kelola Jadwal <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i></a>
            </section>
        </div>

        <section>
            <div class="dashboard-section-heading"><div><h2>Akses Cepat</h2><p>Lanjutkan aktivitas pelayanan Anda.</p></div></div>
            <div class="grid gap-3 md:grid-cols-3">
                <x-dashboard.shortcut :href="route('periksa-pasien.index')" icon="fa-stethoscope" title="Pemeriksaan Pasien" description="Antrean, catatan, dan resep obat" />
                <x-dashboard.shortcut :href="route('riwayat-pasien.index')" icon="fa-notes-medical" title="Riwayat Pasien" description="Lihat pemeriksaan yang sudah selesai" />
                <x-dashboard.shortcut :href="route('profile.edit')" icon="fa-user-lock" title="Profil Saya" description="Informasi akun dan ganti password" />
            </div>
        </section>
    </div>
</x-layouts.app>
