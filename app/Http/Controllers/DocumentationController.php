<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class DocumentationController extends Controller
{
    public function index(): View
    {
        return view('docs.index', [
            'stages' => config('bandpulse.stages', []),
            'efsetRanges' => config('bandpulse.efset_cefr_ranges', []),
            'listeningTable' => config('bandpulse.ielts_conversion.listening', []),
            'readingTable' => config('bandpulse.ielts_conversion.reading', []),
            'errorCodes' => config('bandpulse.error_codes', []),
            'mappingStatuses' => config('bandpulse.mapping_statuses', []),
            'benchmark' => (float) config('bandpulse.academic_readiness_benchmark', 4.0),
        ]);
    }
}
