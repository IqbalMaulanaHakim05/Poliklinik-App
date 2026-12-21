<x-layouts.app title="Data Poli">
    <x-table-header title="Data Poli" description="Kelola layanan poli yang tersedia.">
        <a href="{{ route('polis.create') }}" class="table-button table-button-primary"><i class="fas fa-plus" aria-hidden="true"></i> Tambah Poli</a>
    </x-table-header>

    <x-data-table label="Data Poli">
        <x-slot:head>
            <tr>
                <th scope="col">Nama Poli</th>
                <th scope="col">Keterangan</th>
                <th scope="col" class="table-cell-actions">Aksi</th>
            </tr>
        </x-slot:head>
        @forelse ($polis as $poli)
            <tr>
                <td class="table-primary">{{ $poli->nama_poli }}</td>
                <td class="table-description">{{ $poli->keterangan ?: '—' }}</td>
                <td class="table-cell-actions">
                    <div class="table-actions">
                        <a href="{{ route('polis.edit', $poli->id) }}" class="table-action table-action-edit">
                            <i class="fas fa-pen" aria-hidden="true"></i>
                            Edit
                        </a>
                        <form action="{{ route('polis.destroy', $poli->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus poli ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="table-action table-action-delete">
                                <i class="fas fa-trash" aria-hidden="true"></i>
                                Hapus
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <x-table-empty :columns="3" message="Belum ada data poli" />
        @endforelse
    </x-data-table>
</x-layouts.app>
