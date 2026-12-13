<?php

declare(strict_types=1);

namespace App\Http\Controllers\Frontend;

use App\Enums\ExperienceLevel;
use App\Enums\Specialization;
use App\Http\Controllers\Controller;
use App\Http\Requests\Linguist\SubmitLinguistApplicationRequest;
use App\Models\Language;
use App\Services\Linguist\LinguistApplicationService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/** "Become a translator" page and its application form. */
class TranslatorController extends Controller
{
    public function show(): View
    {
        return view('pages.translator', [
            'languages' => Language::query()->where('is_active', true)->orderByDesc('is_popular')->orderBy('name_en')->get(['id', 'name_en', 'code']),
            'countries' => config('linguists.countries'),
            'experience' => ExperienceLevel::cases(),
            'specializations' => Specialization::cases(),
        ]);
    }

    public function apply(SubmitLinguistApplicationRequest $request, LinguistApplicationService $applications): JsonResponse
    {
        $application = $applications->submit($request->applicationData(), $request->file('cv'), $request->ip());

        return response()->json([
            'reference' => $application->reference,
            'first_name' => $application->splitName()[0],
            'email' => $application->email,
        ], 201);
    }
}
