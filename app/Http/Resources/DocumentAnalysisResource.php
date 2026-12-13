<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Services\Documents\DocumentAnalysis;
use App\Services\Pricing\PricingService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Estimates for one uploaded file. The customer (or an admin) may change the page and
 * word counts within "limits" before checkout; prices use the confirmed figures (POST /quote).
 *
 * @property-read DocumentAnalysis $resource
 */
class DocumentAnalysisResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $analysis = $this->resource;

        return [
            'kind' => $analysis->kind->value,
            'kind_label' => $analysis->kind->label(),
            'estimated_pages' => $analysis->pages,
            'estimated_words' => $analysis->words,
            'estimated_characters' => $analysis->characters, // excluding spaces
            'basis' => $analysis->basis,
            'note' => $analysis->note,
            'editable' => true,
            'limits' => [
                'pages' => ['min' => 1, 'max' => PricingService::MAX_PAGES],
                'words' => ['min' => 1, 'max' => PricingService::MAX_WORDS],
            ],
        ];
    }
}
