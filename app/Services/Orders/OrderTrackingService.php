<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\AssignmentStatus;
use App\Enums\DocumentFileKind;
use App\Enums\OrderFileKind;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderFile;
use App\Services\ActivityLog\ActivityLogService;
use App\Services\Documents\DocumentAnalysisException;
use App\Services\Documents\DocumentAnalyzerService;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * The public tracking page. An order is found only by its number together with the email used to
 * place it; once found, its id is kept in the visitor's session so the files can be downloaded
 * and changed without sending the email again.
 */
class OrderTrackingService
{
    private const SESSION_KEY = 'tracked_orders';

    /** How many orders one session can hold (oldest dropped first). */
    private const SESSION_LIMIT = 10;

    public function __construct(
        private readonly OrderFileService $files,
        private readonly DocumentAnalyzerService $analyzer,
        private readonly ActivityLogService $activity,
    ) {}

    /** The same answer for a wrong number and a wrong email, so neither can be guessed on its own. */
    public function find(string $number, string $email): ?Order
    {
        return Order::query()
            ->where('number', mb_strtoupper(trim($number)))
            ->where('customer_email', mb_strtolower(trim($email)))
            ->first();
    }

    public function remember(Session $session, Order $order): void
    {
        $ids = array_values(array_diff((array) $session->get(self::SESSION_KEY, []), [$order->id]));
        $ids[] = $order->id;
        $session->put(self::SESSION_KEY, array_slice($ids, -self::SESSION_LIMIT));
    }

    public function isRemembered(Session $session, Order $order): bool
    {
        return in_array($order->id, (array) $session->get(self::SESSION_KEY, []), true);
    }

    /** Customers can add documents until translation starts. */
    public function canAddFiles(Order $order): bool
    {
        return in_array($order->status, [OrderStatus::PendingPayment, OrderStatus::Received, OrderStatus::FilesChecked], true);
    }

    /**
     * @param  list<UploadedFile>  $uploads
     * @return list<OrderFile>
     *
     * @throws ValidationException
     */
    public function addFiles(Order $order, array $uploads): array
    {
        if (! $this->canAddFiles($order)) {
            throw ValidationException::withMessages(['files' => 'Translation has started, so files can no longer be added here. Contact us and we will help.']);
        }

        $stored = array_map(function (UploadedFile $file) use ($order): OrderFile {
            try {
                $analysis = $this->analyzer->analyze($file, DocumentFileKind::fromExtension((string) $file->extension()));
                $counts = ['analyzed_pages' => $analysis->pages, 'words' => $analysis->words];
            } catch (DocumentAnalysisException) {
                $counts = [];
            }

            return $this->files->store($order, $file, OrderFileKind::Source, null, null, $counts);
        }, $uploads);

        $this->activity->order('order.customer_files', "{$order->customer_name} added ".count($stored)." file(s) to {$order->number}", $order, ['files' => count($stored)]);

        return $stored;
    }

    public function updatePreferences(Order $order, bool $email, bool $sms): Order
    {
        $order->forceFill(['notify_email' => $email, 'notify_sms' => $sms && filled($order->customer_phone)])->save();

        return $order;
    }

    /** The linguist the customer sees ("Elena M."), once one has accepted the work. */
    public function linguistName(Order $order): ?string
    {
        $assignment = $order->assignments()
            ->whereIn('status', [AssignmentStatus::Accepted->value, AssignmentStatus::InProgress->value, AssignmentStatus::Delivered->value, AssignmentStatus::RevisionRequested->value, AssignmentStatus::Completed->value])
            ->with('linguist')->latest('accepted_at')->first();

        return $assignment ? \App\Notifications\Orders\OrderMailFormat::linguistName($assignment->linguist) : null;
    }
}
