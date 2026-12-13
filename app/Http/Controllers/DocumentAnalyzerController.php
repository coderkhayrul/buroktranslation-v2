<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\AnalyzeDocumentRequest;
use App\Http\Resources\DocumentAnalysisResource;
use App\Services\Documents\DocumentAnalysisException;
use App\Services\Documents\DocumentAnalyzerService;
use Illuminate\Http\JsonResponse;

/** POST /documents/analyze: page, word and character estimates for one upload (JSON). */
class DocumentAnalyzerController extends Controller
{
    public function __invoke(AnalyzeDocumentRequest $request, DocumentAnalyzerService $analyzer): DocumentAnalysisResource|JsonResponse
    {
        try {
            return new DocumentAnalysisResource($analyzer->analyze($request->file('file'), $request->kind()));
        } catch (DocumentAnalysisException $e) {
            // Same shape as a validation error, so the form shows it under the file.
            return response()->json(['message' => $e->getMessage(), 'errors' => ['file' => [$e->getMessage()]]], 422);
        }
    }
}
