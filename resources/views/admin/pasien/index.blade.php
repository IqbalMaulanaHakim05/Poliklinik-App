<x-layouts.app title="Data Pasien">
    <x-table-header title="Data Pasien" description="Kelola informasi pasien yang terdaftar.">
        <x-export-buttons dataset="pasien" />
        <a href="{{ route('pasien.create') }}" class="table-button table-button-primary"><i class="fas fa-plus" aria-hidden="true"></i> Tambah Pasien</a>
    </x-table-header>

    <x-data-table label="Data Pasien">
        <x-slot:head>
            <tr>
                <th scope="col">Nama Pasien</th>
                <th scope="col">Email</th>
                <th scope="col">No. KTP</th>
                <th scope="col">No. HP</th>
                <th scope="col">Alamat</th>
                <th scope="col" class="table-cell-actions">Aksi</th>
            </tr>
        </x-slot:head>
        @forelse ($pasiens as $pasien)
            <tr>
                <td class="table-primary">{{ $pasien->nama }}</td>
                <td class="table-nowrap">{{ $pasien->email }}</td>
                <td class="table-nowrap">{{ $pasien->no_ktp ?? '-' }}</td>
                <td class="table-nowrap">{{ $pasien->no_hp ?? '-' }}</td>
                <td class="table-description">{{ $pasien->alamat ?? '-' }}</td>
                <td class="table-cell-actions">
                    <div class="table-actions">
                        <a href="{{ route('pasien.edit', $pasien->id) }}" class="table-action table-action-edit">
                            <i class="fas fa-pen text-xs" aria-hidden="true"></i> Edit
                        </a>
                        <form action="{{ route('pasien.destroy', $pasien->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus pasien ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="table-action table-action-delete">
                                <i class="fas fa-trash text-xs" aria-hidden="true"></i> Hapus
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <x-table-empty :columns="6" message="Belum ada data pasien" />
        @endforelse
    </x-data-table>
</x-layouts.app>
