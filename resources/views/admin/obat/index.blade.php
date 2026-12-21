<x-layouts.app title="Data Obat">
    <x-table-header title="Data Obat" description="Kelola obat, harga, dan persediaan.">
        <x-export-buttons dataset="obat" />
        <a href="{{ route('obat.create') }}" class="table-button table-button-primary"><i class="fas fa-plus" aria-hidden="true"></i> Tambah Obat</a>
    </x-table-header>

    <x-data-table label="Data Obat">
        <x-slot:head>
            <tr>
                <th scope="col">Nama Obat</th>
                <th scope="col">Kemasan</th>
                <th scope="col" class="table-number">Harga</th>
                <th scope="col" class="table-number">Stok</th>
                <th scope="col" class="table-cell-actions">Aksi</th>
            </tr>
        </x-slot:head>
        @forelse ($obats as $obat)
            <tr>
                <td class="table-primary">{{ $obat->nama_obat }}</td>
                <td>{{ $obat->kemasan ?: '—' }}</td>
                <td class="table-number">Rp {{ number_format($obat->harga, 0, ',', '.') }}</td>
                <td class="table-number"><span class="table-status {{ $obat->stok > 0 ? 'table-status-success' : 'table-status-danger' }}">{{ $obat->stok }}</span></td>
                <td class="table-cell-actions">
                    <div class="table-actions">
                        <a href="{{ route('obat.edit', $obat) }}" class="table-action table-action-edit"><i class="fas fa-pen text-xs" aria-hidden="true"></i> Edit</a>
                        <form action="{{ route('obat.destroy', $obat) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus obat ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="table-action table-action-delete"><i class="fas fa-trash text-xs" aria-hidden="true"></i> Hapus</button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <x-table-empty :columns="5" message="Belum ada data obat" />
        @endforelse
    </x-data-table>
</x-layouts.app>
