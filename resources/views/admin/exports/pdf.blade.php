<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $report->title }}</title>
    <style>
        @page { margin: 32px 30px 40px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #334155; }
        h1 { margin: 0 0 6px; font-size: 21px; color: #2d4499; }
        .meta { margin-bottom: 20px; color: #64748b; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        thead { display: table-header-group; }
        th { background: #2d4499; color: white; text-align: left; }
        th, td { border: 1px solid #cbd5e1; padding: 8px; overflow-wrap: break-word; }
        tr { page-break-inside: avoid; }
        tbody tr:nth-child(even) { background: #f8fafc; }
        footer { position: fixed; bottom: -25px; font-size: 8px; color: #64748b; }
        .page:after { content: counter(page); }
    </style>
</head>
<body>
    <footer>Poliklinik | {{ $report->title }} | Halaman <span class="page"></span></footer>
    <h1>{{ $report->title }}</h1>
    <div class="meta">Poliklinik | Dicetak {{ now()->format('d/m/Y H:i') }} | {{ count($report->rows) }} data</div>
    <table>
        <thead><tr>@foreach ($report->headings as $heading)<th>{{ $heading }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse ($report->rows as $row)
                <tr>@foreach ($row as $value)<td>{{ $value }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($report->headings) }}">Belum ada data.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
