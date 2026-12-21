@props(['dataset'])
<div class="table-export-actions" aria-label="Export data">
    <a href="{{ route('admin.export', ['dataset' => $dataset, 'format' => 'excel']) }}" class="table-button table-button-excel"><i class="fas fa-file-excel" aria-hidden="true"></i> Export Excel</a>
    <a href="{{ route('admin.export', ['dataset' => $dataset, 'format' => 'pdf']) }}" class="table-button table-button-pdf"><i class="fas fa-file-pdf" aria-hidden="true"></i> Export PDF</a>
</div>
