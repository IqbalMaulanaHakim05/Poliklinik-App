@props(['details'])

<x-data-table label="Daftar Obat" :embedded="true">
    <x-slot:head>
        <tr>
            <th scope="col">Nama Obat</th>
            <th scope="col">Kemasan</th>
            <th scope="col" class="table-number">Jumlah</th>
            <th scope="col" class="table-number">Harga Satuan</th>
            <th scope="col" class="table-number">Subtotal</th>
        </tr>
    </x-slot:head>
    @forelse ($details as $detail)
        <tr>
            <td class="table-primary">{{ $detail->obat?->nama_obat ?? 'Obat tidak tersedia' }}</td>
            <td>{{ $detail->obat?->kemasan ?: '-' }}</td>
            <td class="table-number">{{ $detail->jumlah }}</td>
            <td class="table-number">{{ $detail->harga_satuan === null ? 'Harga belum tercatat' : 'Rp '.number_format($detail->harga_satuan, 0, ',', '.') }}</td>
            <td class="table-number">{{ $detail->harga_satuan === null ? '-' : 'Rp '.number_format($detail->harga_satuan * $detail->jumlah, 0, ',', '.') }}</td>
        </tr>
    @empty
        <x-table-empty :columns="5" message="Tidak ada obat yang diresepkan." />
    @endforelse
</x-data-table>
