<x-layouts.app title="Jadwal Periksa">
    <x-table-header title="Jadwal Periksa" description="Atur jadwal praktik yang tersedia untuk pasien.">
        <a href="{{ route('jadwal-periksa.create') }}" class="table-button table-button-primary"><i class="fas fa-plus" aria-hidden="true"></i> Tambah Jadwal</a>
    </x-table-header>

    <x-data-table label="Jadwal Periksa">
        <x-slot:head>
            <tr>
                <th scope="col" class="table-number">ID</th>
                <th scope="col">Hari</th>
                <th scope="col">Jam Mulai</th>
                <th scope="col">Jam Selesai</th>
                <th scope="col" class="table-cell-actions">Aksi</th>
            </tr>
        </x-slot:head>
        @forelse ($jadwals as $jadwal)
            <tr>
                <td class="table-number">{{ $jadwal->id }}</td>
                <td class="table-primary">{{ $jadwal->hari }}</td>
                <td class="table-nowrap">{{ substr($jadwal->jam_mulai, 0, 5) }}</td>
                <td class="table-nowrap">{{ substr($jadwal->jam_selesai, 0, 5) }}</td>
                <td class="table-cell-actions">
                    <div class="table-actions">
                        <a href="{{ route('jadwal-periksa.edit', $jadwal->id) }}" class="table-action table-action-edit"><i class="fas fa-pen text-xs" aria-hidden="true"></i> Edit</a>
                        <form action="{{ route('jadwal-periksa.destroy', $jadwal->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus jadwal ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="table-action table-action-delete"><i class="fas fa-trash text-xs" aria-hidden="true"></i> Hapus</button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <x-table-empty :columns="5" message="Belum ada jadwal periksa." />
        @endforelse
    </x-data-table>
</x-layouts.app>
