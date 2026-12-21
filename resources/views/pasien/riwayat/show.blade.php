<x-layouts.app title="Detail Pemeriksaan">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold text-slate-800">Detail Pemeriksaan</h1>
        <a href="{{ route('pasien.riwayat.index') }}" class="btn btn-sm">Kembali ke Riwayat</a>
    </div>

    <div class="space-y-5">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="mb-4 text-lg font-bold text-slate-800">Informasi Kunjungan</h2>
            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-500">Poli</dt><dd class="mt-1 font-semibold">{{ $pendaftaran->jadwalPeriksa?->dokter?->poli?->nama_poli ?? 'Poli belum tersedia' }}</dd></div>
                <div><dt class="text-slate-500">Dokter</dt><dd class="mt-1 font-semibold">{{ $pendaftaran->jadwalPeriksa?->dokter?->nama ?? 'Dokter belum tersedia' }}</dd></div>
                <div><dt class="text-slate-500">Tanggal Jadwal</dt><dd class="mt-1">{{ $pendaftaran->tanggal_kunjungan?->format('d/m/Y') ?? 'Tanggal belum tercatat' }}</dd></div>
                <div><dt class="text-slate-500">Nomor Antrean</dt><dd class="mt-1">{{ $pendaftaran->no_antrian }}</dd></div>
                <div><dt class="text-slate-500">Tanggal Pemeriksaan</dt><dd class="mt-1">{{ \Illuminate\Support\Carbon::parse($periksa->tgl_periksa)->format('d/m/Y H:i') }}</dd></div>
                <div><dt class="text-slate-500">Status Pemeriksaan</dt><dd class="mt-1"><span class="badge badge-success">Sudah Diperiksa</span></dd></div>
                <div class="sm:col-span-2"><dt class="text-slate-500">Keluhan</dt><dd class="mt-1 whitespace-pre-line">{{ $pendaftaran->keluhan }}</dd></div>
            </dl>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="mb-3 text-lg font-bold text-slate-800">Catatan Dokter</h2>
            <p class="whitespace-pre-line text-sm text-slate-700">{{ $periksa->catatan ?: 'Tidak ada catatan dokter.' }}</p>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <h2 class="px-6 py-4 text-lg font-bold text-slate-800">Daftar Obat</h2>
            <x-resep-obat :details="$periksa->detailPeriksas" />
        </section>

        <section class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-indigo-100 bg-indigo-50 p-6">
            <h2 class="font-bold text-slate-800">Total Biaya Pemeriksaan</h2>
            <p class="text-2xl font-bold text-indigo-800">Rp {{ number_format($periksa->biaya_periksa, 0, ',', '.') }}</p>
        </section>
    </div>
</x-layouts.app>
