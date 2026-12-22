<?php

namespace App\Http\Controllers\Api\Support;

use App\Http\Controllers\Controller;
use App\Http\Requests\Support\ReportFilterRequest;
use App\Services\Support\Reports\SupportReportService;
use Illuminate\Http\JsonResponse;

class ReportController extends Controller
{
    public function __construct(protected SupportReportService $reports) {}

    public function summary(ReportFilterRequest $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => $this->reports->summary(
                $request->user(),
                $request->validated()
            ),
        ]);
    }

    public function breakdown(ReportFilterRequest $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => $this->reports->breakdown(
                $request->user(),
                $request->validated()
            ),
        ]);
    }
}
