<x-layouts.app title="Periksa Pasien">
    <x-table-header title="Periksa Pasien" description="Lihat antrean kunjungan dan lakukan pemeriksaan.">
    </x-table-header>

    <x-data-table label="Periksa Pasien">
        <x-slot:head>
            <tr>
                <th scope="col" class="table-number">ID</th>
                <th scope="col">Pasien</th>
                <th scope="col">Tanggal / Jadwal</th>
                <th scope="col">Keluhan</th>
                <th scope="col" class="table-number">No. Antrean</th>
                <th scope="col" class="table-cell-actions">Aksi</th>
            </tr>
        </x-slot:head>
        @forelse ($daftarPasien as $pendaftaran)
            <tr>
                <td class="table-number">{{ $pendaftaran->id }}</td>
                <td class="table-primary">{{ $pendaftaran->pasien?->nama ?? '-' }}</td>
                <td class="table-nowrap">
                    <div>{{ $pendaftaran->tanggal_kunjungan?->format('d/m/Y') ?? 'Tanggal belum tercatat' }}</div>
                    <div class="mt-1 text-xs text-slate-500">{{ $pendaftaran->jadwalPeriksa?->hari }} {{ substr($pendaftaran->jadwalPeriksa?->jam_mulai ?? '', 0, 5) }} - {{ substr($pendaftaran->jadwalPeriksa?->jam_selesai ?? '', 0, 5) }}</div>
                </td>
                <td class="table-description">{{ $pendaftaran->keluhan ?: '-' }}</td>
                <td class="table-number">{{ $pendaftaran->no_antrian }}</td>
                <td class="table-cell-actions">
                    @if ($pendaftaran->periksas->isNotEmpty())
                        <span class="table-status table-status-success"><i class="fas fa-circle-check" aria-hidden="true"></i> Sudah Diperiksa</span>
                    @else
                        <a class="table-action table-action-primary" href="{{ route('periksa-pasien.create', $pendaftaran->id) }}"><i class="fas fa-stethoscope" aria-hidden="true"></i> Periksa</a>
                    @endif
                </td>
            </tr>
        @empty
            <x-table-empty :columns="6" message="Belum ada pasien terdaftar." />
        @endforelse
    </x-data-table>
</x-layouts.app>
