<x-layouts.app title="Riwayat Pasien">
    <x-table-header title="Riwayat Pasien" description="Lihat hasil pemeriksaan pasien yang Anda tangani.">
    </x-table-header>

    <x-data-table label="Riwayat Pasien">
        <x-slot:head>
            <tr>
                <th scope="col" class="table-number">ID</th>
                <th scope="col">Pasien</th>
                <th scope="col">Keluhan</th>
                <th scope="col">Tanggal Periksa</th>
                <th scope="col" class="table-cell-actions">Aksi</th>
            </tr>
        </x-slot:head>
        @forelse ($riwayats as $periksa)
            <tr>
                <td class="table-number">{{ $periksa->id }}</td>
                <td class="table-primary">{{ $periksa->daftarPoli->pasien->nama }}</td>
                <td class="table-description">{{ $periksa->daftarPoli->keluhan ?: '-' }}</td>
                <td class="table-nowrap">{{ \Carbon\Carbon::parse($periksa->tgl_periksa)->format('d/m/Y H:i') }}</td>
                <td class="table-cell-actions"><a href="{{ route('riwayat-pasien.show', $periksa->id) }}" class="table-action table-action-primary"><i class="fas fa-eye" aria-hidden="true"></i> Detail</a></td>
            </tr>
        @empty
            <x-table-empty :columns="5" message="Belum ada riwayat pemeriksaan." />
        @endforelse
        <x-slot:footer>{{ $riwayats->links() }}</x-slot:footer>
    </x-data-table>
</x-layouts.app>
