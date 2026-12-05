<?php

namespace App\eraCms\Admin\Controllers;

use App\eraCms\Admin\Dictionary\ExportFormatType;
use App\eraCms\Admin\Exports\AdminListExporter;
use App\eraCms\Domain\Admin\AdminSectionContext;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Downloads an admin list section in the requested format.
 *
 * Authorization is the AdminExportRole middleware's job, and the format is
 * constrained on the route, so the action only has to resolve the section.
 */
class AdminListExportController extends Controller
{
    public function __invoke(Request $request, string $section, ExportFormatType $format): BinaryFileResponse
    {
        $context = AdminSectionContext::fromRoute($request);

        abort_unless($context instanceof AdminSectionContext, 404);

        $export = new AdminListExporter($context, $request, $format);

        return Excel::download(
            $export,
            $export->fileName(),
            $format->writerType(),
            ['Content-Type' => $format->mimeType()],
        );
    }
}
