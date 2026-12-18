<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\OrderFileKind;
use App\Models\Admin;
use App\Models\Assignment;
use App\Models\Linguist;
use App\Models\Order;
use App\Models\OrderFile;
use App\Services\Admin\StorageUsageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Order documents on the private "local" disk under random names. Never served directly:
 * downloads go through a policy-checked controller.
 */
class OrderFileService
{
    private const DISK = 'local';

    public function __construct(private readonly StorageUsageService $storageUsage) {}

    /**
     * @param  Admin|Linguist|null  $uploader  null when the customer uploaded it
     * @param  array{pages?: ?int, analyzed_pages?: ?int, words?: ?int}  $counts  page / word counts for customer documents
     */
    public function store(Order $order, UploadedFile $file, OrderFileKind $kind, Admin|Linguist|null $uploader, ?Assignment $assignment = null, array $counts = []): OrderFile
    {
        $path = $file->store('order-files/'.$order->id, self::DISK);

        $record = new OrderFile;
        $record->forceFill([
            'order_id' => $order->id,
            'assignment_id' => $assignment?->id,
            'kind' => $kind,
            'path' => $path,
            'name' => $this->cleanName($file->getClientOriginalName(), $file->extension()),
            'mime' => (string) $file->getMimeType(),
            'size' => (int) $file->getSize(),
            'uploaded_by_admin_id' => $uploader instanceof Admin ? $uploader->id : null,
            'uploaded_by_linguist_id' => $uploader instanceof Linguist ? $uploader->id : null,
            'pages' => $counts['pages'] ?? null,
            'analyzed_pages' => $counts['analyzed_pages'] ?? null,
            'words' => $counts['words'] ?? null,
        ]);

        try {
            $record->save();
        } catch (\Throwable $e) {
            Storage::disk(self::DISK)->delete($path);

            throw $e;
        }

        $this->storageUsage->flush();

        return $record;
    }

    public function download(OrderFile $file): StreamedResponse
    {
        abort_unless(Storage::disk(self::DISK)->exists($file->path), 404);

        return Storage::disk(self::DISK)->download($file->path, $file->name, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Images and PDFs shown in the browser (admin preview). Anything else is downloaded. */
    public function preview(OrderFile $file): StreamedResponse
    {
        abort_unless($file->canPreview() && Storage::disk(self::DISK)->exists($file->path), 404);

        return Storage::disk(self::DISK)->response($file->path, $file->name, [
            'Content-Type' => $file->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox",
        ], 'inline');
    }

    /** Copy a file stored elsewhere on the private disk (a quote's document) into an order. */
    public function adopt(Order $order, string $path, string $name, string $mime, int $size): OrderFile
    {
        $newPath = 'order-files/'.$order->id.'/'.basename($path);
        Storage::disk(self::DISK)->copy($path, $newPath);

        $record = new OrderFile;
        $record->forceFill([
            'order_id' => $order->id, 'kind' => OrderFileKind::Source, 'path' => $newPath,
            'name' => $name, 'mime' => $mime, 'size' => $size,
        ])->save();
        $this->storageUsage->flush();

        return $record;
    }

    public function delete(OrderFile $file): void
    {
        Storage::disk(self::DISK)->delete($file->path);
        $file->delete();
        $this->storageUsage->flush();
    }

    /** Display name only: letters, digits, spaces, dot, dash and underscore, with the validated extension. */
    private function cleanName(string $name, ?string $extension): string
    {
        $base = trim((string) preg_replace('/[^\pL\pN ._-]+/u', '', pathinfo($name, PATHINFO_FILENAME)));

        return mb_substr($base !== '' ? $base : 'document', 0, 120).'.'.($extension ?: 'bin');
    }
}
