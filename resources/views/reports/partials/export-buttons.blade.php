{{-- Export dropdown: pass $reportType e.g. 'assets', 'assignments' --}}
<div class="btn-group">
    <button type="button" class="btn btn-primary btn-sm dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
        <i class="bi bi-download me-1"></i>Export
    </button>
    <ul class="dropdown-menu dropdown-menu-end">
        <li><a class="dropdown-item" href="{{ route('reports.export', $reportType) }}?format=csv"><i class="bi bi-filetype-csv me-2"></i>CSV</a></li>
        <li><a class="dropdown-item" href="{{ route('reports.export', $reportType) }}?format=excel"><i class="bi bi-file-earmark-excel me-2"></i>Excel</a></li>
        <li><a class="dropdown-item" href="{{ route('reports.export', $reportType) }}?format=pdf"><i class="bi bi-file-earmark-pdf me-2"></i>PDF</a></li>
    </ul>
</div>
<button onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer me-1"></i>Print</button>
