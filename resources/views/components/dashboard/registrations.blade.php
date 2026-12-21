@props(['registrations', 'admin' => false])
<x-data-table label="Pendaftaran terbaru">
    <x-slot:head>
        <tr>
            @if ($admin)<th scope="col">Pasien</th>@endif
            <th scope="col">Poli / Dokter</th>
            <th scope="col">Tanggal</th>
            <th scope="col" class="table-number">Antrean</th>
            <th scope="col">Status</th>
            @unless ($admin)<th scope="col" class="table-cell-actions">Aksi</th>@endunless
        </tr>
    </x-slot:head>
    @forelse ($registrations as $registration)
        <tr>
            @if ($admin)<td class="table-primary">{{ $registration->pasien?->nama ?? '-' }}</td>@endif
            <td>
                <p class="font-semibold text-slate-800">{{ $registration->jadwalPeriksa?->dokter?->poli?->nama_poli ?? 'Poli belum tersedia' }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $registration->jadwalPeriksa?->dokter?->nama ?? 'Dokter belum tersedia' }}</p>
            </td>
            <td class="table-nowrap">{{ $registration->tanggal_kunjungan?->format('d/m/Y') ?? 'Tanggal belum tercatat' }}</td>
            <td class="table-number">{{ $registration->no_antrian }}</td>
            <td><span class="table-status {{ $registration->periksas_exists ? 'table-status-success' : 'table-status-warning' }}">{{ $registration->periksas_exists ? 'Sudah Diperiksa' : 'Belum Diperiksa' }}</span></td>
            @unless ($admin)
                <td class="table-cell-actions">
                    @if ($registration->periksas_exists)
                        <a class="table-action table-action-primary" href="{{ route('pasien.riwayat.show', $registration->id) }}"><i class="fas fa-eye" aria-hidden="true"></i> Detail</a>
                    @else
                        <span class="text-xs text-slate-500">Menunggu pemeriksaan</span>
                    @endif
                </td>
            @endunless
        </tr>
    @empty
        <x-table-empty :columns="5" message="Belum ada pendaftaran. Pendaftaran terbaru akan tampil di sini." />
    @endforelse
</x-data-table>
