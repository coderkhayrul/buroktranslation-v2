<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Models\Admin;
use App\Models\BlogPost;
use App\Models\CmsPage;
use App\Models\Media;
use App\Services\ActivityLog\ActivityLogService;
use App\Services\Admin\StorageUsageService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Media library: files are stored on the public disk under media/YYYY/MM with random names
 * (the client's filename is kept only as a label).
 */
class MediaService
{
    public const DISK = 'public';

    public const TYPES = ['images' => 'Images', 'documents' => 'Documents'];

    public function __construct(
        private readonly ActivityLogService $activity,
        private readonly StorageUsageService $storageUsage,
    ) {}

    /** @param array{q: ?string, type: ?string} $filters */
    public function paginate(array $filters, int $perPage = 24): LengthAwarePaginator
    {
        return Media::query()
            ->with('uploadedBy:id,name')
            ->when($filters['type'] === 'images', fn (Builder $q) => $q->images())
            ->when($filters['type'] === 'documents', fn (Builder $q) => $q->where('mime_type', 'not like', 'image/%'))
            ->when($filters['q'], function (Builder $q, string $term): void {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(fn (Builder $inner) => $inner->where('original_name', 'like', $like)->orWhere('alt', 'like', $like)->orWhere('title', 'like', $like));
            })
            ->latest()
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** Images for the featured / social image pickers. @return Collection<int, Media> */
    public function imageOptions(int $limit = 200): Collection
    {
        return Media::query()->images()->latest('id')->limit($limit)->get(['id', 'original_name', 'title', 'alt', 'path', 'disk', 'mime_type']);
    }

    /**
     * @param  list<UploadedFile>  $files
     * @return list<Media>
     */
    public function upload(array $files, ?string $alt, Admin $by): array
    {
        $stored = [];

        try {
            return DB::transaction(function () use ($files, $alt, $by, &$stored): array {
                $media = [];

                foreach ($files as $file) {
                    $path = $file->store('media/'.now()->format('Y/m'), self::DISK); // random hashName(), never the client name
                    $stored[] = $path;
                    $dimensions = str_starts_with((string) $file->getMimeType(), 'image/') ? @getimagesize($file->getRealPath()) : false;

                    $item = new Media(['alt' => $alt]);
                    $item->forceFill([
                        'disk' => self::DISK,
                        'path' => $path,
                        'original_name' => mb_substr(basename($file->getClientOriginalName()), 0, 255),
                        'mime_type' => (string) $file->getMimeType(),
                        'extension' => strtolower($file->extension()),
                        'size' => (int) $file->getSize(),
                        'width' => $dimensions ? $dimensions[0] : null,
                        'height' => $dimensions ? $dimensions[1] : null,
                        'uploaded_by_admin_id' => $by->id,
                    ])->save();

                    $media[] = $item;
                }

                $this->activity->admin('media.uploaded', sprintf('Uploaded %d file(s) to the media library', count($media)), $media[0] ?? null, ['ids' => array_map(fn (Media $m): int => $m->id, $media)], $by);
                $this->storageUsage->flush();

                return $media;
            });
        } catch (\Throwable $e) {
            Storage::disk(self::DISK)->delete($stored);

            throw $e;
        }
    }

    /** @param array{alt: ?string, title: ?string} $data */
    public function update(Media $media, array $data, Admin $by): Media
    {
        $media->fill($data);
        $changed = array_keys($media->getDirty());
        $media->save();

        if ($changed !== []) {
            $this->activity->admin('media.updated', "Edited the media file {$media->original_name}", $media, ['changed' => $changed], $by);
        }

        return $media;
    }

    /** Where a file is used (featured or social image). @return array{pages: int, posts: int} */
    public function usage(Media $media): array
    {
        $uses = fn (Builder $q) => $q->where('featured_media_id', $media->id)->orWhere('og_image_id', $media->id);

        return [
            'pages' => CmsPage::query()->where($uses)->count(),
            'posts' => BlogPost::query()->where($uses)->count(),
        ];
    }

    /** Pages and posts that used it lose the image (FK set null); the file is removed after the row. */
    public function delete(Media $media, Admin $by): void
    {
        $path = $media->path;
        $disk = $media->disk;
        $name = $media->original_name;

        $media->delete();
        Storage::disk($disk)->delete($path);
        $this->storageUsage->flush();

        $this->activity->admin('media.deleted', "Removed the media file {$name}", null, ['path' => $path], $by);
    }
}
