<?php

namespace App\Http\Controllers\Admin;

use App\Exports\MasterDataExport;
use App\Http\Controllers\Controller;
use App\Reports\MasterDataReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;

class ExportController extends Controller
{
    public function __invoke(string $dataset, string $format)
    {
        $report = MasterDataReport::make($dataset);
        $filename = 'data-'.$dataset;

        if ($format === 'excel') {
            return Excel::download(new MasterDataExport($report), $filename.'.xlsx');
        }

        return Pdf::loadView('admin.exports.pdf', compact('report'))
            ->setPaper('a4', 'landscape')
            ->setOption('isRemoteEnabled', false)
            ->download($filename.'.pdf');
    }
}
