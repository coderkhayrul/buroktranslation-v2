<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Content\MediaIndexRequest;
use App\Http\Requests\Admin\Content\StoreMediaRequest;
use App\Http\Requests\Admin\Content\UpdateMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use App\Services\Content\MediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MediaController extends Controller
{
    public function __construct(private readonly MediaService $media) {}

    public function index(MediaIndexRequest $request): View|AnonymousResourceCollection
    {
        Gate::forUser($request->user('admin'))->authorize('viewAny', Media::class);
        $items = $this->media->paginate($request->filters());

        if ($request->wantsJson()) {
            return MediaResource::collection($items);
        }

        return view('admin.media.index', ['items' => $items, 'filters' => $request->filters(), 'types' => MediaService::TYPES]);
    }

    public function store(StoreMediaRequest $request): RedirectResponse|JsonResponse
    {
        $uploaded = $this->media->upload($request->uploads(), $request->alt(), $request->user('admin'));

        if ($request->wantsJson()) {
            return MediaResource::collection(collect($uploaded))->response()->setStatusCode(201);
        }

        return to_route('admin.media.index')->with('status', count($uploaded) === 1 ? '1 file uploaded.' : count($uploaded).' files uploaded.');
    }

    public function edit(Request $request, Media $medium): View
    {
        Gate::forUser($request->user('admin'))->authorize('update', $medium);
        $medium->load('uploadedBy:id,name');

        return view('admin.media.edit', ['item' => $medium, 'usage' => $this->media->usage($medium)]);
    }

    public function update(UpdateMediaRequest $request, Media $medium): RedirectResponse
    {
        $this->media->update($medium, $request->mediaData(), $request->user('admin'));

        return to_route('admin.media.edit', $medium)->with('status', 'Media details saved.');
    }

    public function destroy(Request $request, Media $medium): RedirectResponse
    {
        Gate::forUser($request->user('admin'))->authorize('delete', $medium);
        $this->media->delete($medium, $request->user('admin'));

        return to_route('admin.media.index')->with('status', 'File removed.');
    }
}
