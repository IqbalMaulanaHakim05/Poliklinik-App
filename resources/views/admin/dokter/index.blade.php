<x-layouts.app title="Data Dokter">
    <x-table-header title="Data Dokter" description="Kelola dokter dan poli tempat praktik.">
        <x-export-buttons dataset="dokter" />
        <a href="{{ route('dokter.create') }}" class="table-button table-button-primary"><i class="fas fa-plus" aria-hidden="true"></i> Tambah Dokter</a>
    </x-table-header>

    <x-data-table label="Data Dokter">
        <x-slot:head>
            <tr>
                <th scope="col">Nama Dokter</th>
                <th scope="col">Email</th>
                <th scope="col">No. KTP</th>
                <th scope="col">No. HP</th>
                <th scope="col">Alamat</th>
                <th scope="col">Poli</th>
                <th scope="col" class="table-cell-actions">Aksi</th>
            </tr>
        </x-slot:head>
        @forelse ($dokters as $dokter)
            <tr>
                <td class="table-primary">{{ $dokter->nama }}</td>
                <td class="table-nowrap">{{ $dokter->email }}</td>
                <td class="table-nowrap">{{ $dokter->no_ktp ?? '-' }}</td>
                <td class="table-nowrap">{{ $dokter->no_hp ?? '-' }}</td>
                <td class="table-description">{{ $dokter->alamat ?? '-' }}</td>
                <td>
                    <span class="table-status table-status-info">
                        {{ $dokter->poli?->nama_poli ?? 'Belum Dipilih' }}
                    </span>
                </td>
                <td class="table-cell-actions">
                    <div class="table-actions">
                        <a href="{{ route('dokter.edit', $dokter->id) }}" class="table-action table-action-edit">
                            <i class="fas fa-pen text-xs" aria-hidden="true"></i> Edit
                        </a>
                        <form action="{{ route('dokter.destroy', $dokter->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus dokter ini?')">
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
            <x-table-empty :columns="7" message="Belum ada data dokter" />
        @endforelse
    </x-data-table>
</x-layouts.app>
