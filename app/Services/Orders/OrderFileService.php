<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\OrderFileKind;
use App\Models\Admin;
use App\Models\Assignment;
use App\Models\Linguist;
use App\Models\Order;
use App\Models\OrderFile;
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

    public function store(Order $order, UploadedFile $file, OrderFileKind $kind, Admin|Linguist $uploader, ?Assignment $assignment = null): OrderFile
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
        ]);

        try {
            $record->save();
        } catch (\Throwable $e) {
            Storage::disk(self::DISK)->delete($path);

            throw $e;
        }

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

    public function delete(OrderFile $file): void
    {
        Storage::disk(self::DISK)->delete($file->path);
        $file->delete();
    }

    /** Display name only: letters, digits, spaces, dot, dash and underscore, with the validated extension. */
    private function cleanName(string $name, ?string $extension): string
    {
        $base = trim((string) preg_replace('/[^\pL\pN ._-]+/u', '', pathinfo($name, PATHINFO_FILENAME)));

        return mb_substr($base !== '' ? $base : 'document', 0, 120).'.'.($extension ?: 'bin');
    }
}
