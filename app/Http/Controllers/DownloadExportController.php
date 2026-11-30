<?php

namespace App\Http\Controllers;

use App\Models\Export;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadExportController extends Controller
{
    /**
     * The route has already checked that this admin owns a finished export.
     */
    public function __invoke(Export $export): StreamedResponse
    {
        abort_unless($export->hasFile(), 404, __('That file is no longer available. Export it again.'));

        return Storage::disk('local')->download((string) $export->path, $export->downloadName());
    }
}
