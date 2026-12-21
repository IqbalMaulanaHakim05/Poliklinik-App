<x-layouts.app title="Riwayat Pendaftaran Poli">
    <x-table-header title="Riwayat Pendaftaran Poli" description="Lihat jadwal kunjungan dan hasil pemeriksaan Anda.">
        <a href="{{ route('pasien.daftar') }}" class="table-button table-button-primary"><i class="fas fa-plus" aria-hidden="true"></i> Daftar Poli</a>
    </x-table-header>

    <x-data-table label="Riwayat Pendaftaran Poli">
        <x-slot:head>
            <tr>
                <th scope="col">Poli</th>
                <th scope="col">Dokter</th>
                <th scope="col">Tanggal Jadwal</th>
                <th scope="col" class="table-number">No. Antrean</th>
                <th scope="col">Status Pemeriksaan</th>
                <th scope="col" class="table-cell-actions">Aksi</th>
            </tr>
        </x-slot:head>
        @forelse ($pendaftarans as $pendaftaran)
            <tr>
                <td class="table-primary">{{ $pendaftaran->jadwalPeriksa?->dokter?->poli?->nama_poli ?? 'Poli belum tersedia' }}</td>
                <td>{{ $pendaftaran->jadwalPeriksa?->dokter?->nama ?? 'Dokter belum tersedia' }}</td>
                <td class="table-nowrap">
                    <div>{{ $pendaftaran->tanggal_kunjungan?->format('d/m/Y') ?? 'Tanggal belum tercatat' }}</div>
                    <div class="mt-1 text-xs text-slate-500">
                        {{ $pendaftaran->jadwalPeriksa?->hari }}
                        {{ substr($pendaftaran->jadwalPeriksa?->jam_mulai ?? '', 0, 5) }} - {{ substr($pendaftaran->jadwalPeriksa?->jam_selesai ?? '', 0, 5) }}
                    </div>
                </td>
                <td class="table-number">{{ $pendaftaran->no_antrian }}</td>
                <td>
                    @if ($pendaftaran->periksas_exists)
                        <span class="table-status table-status-success">Sudah Diperiksa</span>
                    @else
                        <span class="table-status table-status-warning">Belum Diperiksa</span>
                    @endif
                </td>
                <td class="table-cell-actions">
                    @if ($pendaftaran->periksas_exists)
                        <a href="{{ route('pasien.riwayat.show', $pendaftaran->id) }}" class="table-action table-action-primary"><i class="fas fa-eye" aria-hidden="true"></i> Detail</a>
                    @else
                        <span class="text-xs text-slate-500">Menunggu pemeriksaan</span>
                    @endif
                </td>
            </tr>
        @empty
            <x-table-empty :columns="6" message="Belum ada riwayat pendaftaran poli. Silakan daftar poli terlebih dahulu." />
        @endforelse
        <x-slot:footer>{{ $pendaftarans->links() }}</x-slot:footer>
    </x-data-table>
</x-layouts.app>
