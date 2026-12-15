<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Linguists;

use App\Http\Controllers\Controller;
use App\Models\OrderFile;
use App\Services\Orders\OrderFileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderFileController extends Controller
{
    public function download(Request $request, OrderFile $file, OrderFileService $files): StreamedResponse
    {
        Gate::forUser($request->user('admin'))->authorize('download', $file);

        return $files->download($file);
    }

    /** Images and PDFs open in a new tab (admins only). */
    public function preview(Request $request, OrderFile $file, OrderFileService $files): StreamedResponse
    {
        Gate::forUser($request->user('admin'))->authorize('download', $file);

        return $files->preview($file);
    }
}
