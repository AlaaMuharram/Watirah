<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChatRequest;
use App\Http\Requests\ExtractOrderRequest;
use App\Services\AiAssistantService;
use App\Services\AiOrderExtractorService;
use Illuminate\Http\JsonResponse;

class AiController extends Controller
{
    public function __construct(
        protected AiOrderExtractorService $extractor,
        protected AiAssistantService $assistant
    ) {}

    public function extract(ExtractOrderRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $result = $this->extractor->extract($validated['text']);

        return response()->json($result);
    }

    public function chat(ChatRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $result = $this->assistant->ask($validated['question']);

        return response()->json($result);
    }
}
