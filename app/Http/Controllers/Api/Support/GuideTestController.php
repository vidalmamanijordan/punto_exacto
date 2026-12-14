<?php

namespace App\Http\Controllers\Api\Support;

use App\Http\Controllers\Controller;
use App\Http\Requests\Support\TestGuideQuestionRequest;
use App\Services\Support\Areas\AreaAccessService;
use App\Services\Support\Guides\GuideMatcherService;
use Illuminate\Http\JsonResponse;

class GuideTestController extends Controller
{
    public function __construct(
        protected GuideMatcherService $matcher,
        protected AreaAccessService $access
    ) {}

    public function __invoke(TestGuideQuestionRequest $request): JsonResponse
    {
        $data = $request->validated();

        $result = $this->matcher->match(
            $data['question'],
            $data['audience'] ?? null,
            $this->access->areaIdsFor($request->user()),
            (bool) ($data['include_drafts'] ?? false)
        );

        return response()->json([
            'success' => true,
            'data' => $result,
        ]);
    }
}
