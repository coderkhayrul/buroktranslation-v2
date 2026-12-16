<?php

declare(strict_types=1);

namespace App\Services\Support;

use App\Enums\ContactMessageStatus;
use App\Models\Admin;
use App\Models\ContactMessage;
use App\Models\ContactMessageReply;
use App\Models\SupportTicket;
use App\Notifications\Support\SupportReplySent;
use App\Services\ActivityLog\ActivityLogService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\Admin\AdminNotificationService;
use App\Enums\AdminNotificationType;
use Illuminate\Support\Str;

/** Contact-form inquiries: read, reply by email, archive, or turn into a support ticket. */
class ContactMessageService
{
    public const TABS = ['inbox' => 'Inbox', 'new' => 'New', 'replied' => 'Replied', 'archived' => 'Archived', 'all' => 'All'];

    public function __construct(
        private readonly ActivityLogService $activity,
        private readonly TicketService $tickets,
        private readonly AdminNotificationService $adminAlerts,
    ) {}

    /** @param array{name: string, email: string, phone: ?string, subject: string, message: string} $data */
    public function receive(array $data, ?string $ip): ContactMessage
    {
        $message = new ContactMessage([...$data, 'email' => mb_strtolower($data['email'])]);
        $message->forceFill(['ip_address' => $ip])->save();

        $this->adminAlerts->notify(
            AdminNotificationType::ContactMessage,
            'New message from :strong'.(filled($message->subject) ? ': '.Str::limit((string) $message->subject, 60) : '.'),
            (string) $message->name,
            route('admin.messages.show', $message, false),
        );

        return $message;
    }

    /** @param array{q: ?string, tab: string} $filters */
    public function paginate(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        return ContactMessage::query()
            ->withCount('replies')
            ->when($filters['tab'] === 'inbox', fn (Builder $q) => $q->where('status', '!=', ContactMessageStatus::Archived->value))
            ->when(in_array($filters['tab'], ['new', 'replied', 'archived'], true), fn (Builder $q) => $q->where('status', $filters['tab']))
            ->when($filters['q'], function (Builder $q, string $term): void {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(fn (Builder $inner) => $inner->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('subject', 'like', $like));
            })
            ->latest()
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** @return array<string, int> */
    public function counts(): array
    {
        $row = ContactMessage::query()->toBase()->selectRaw(
            'count(*) as total, sum(case when status = ? then 1 else 0 end) as new, sum(case when status = ? then 1 else 0 end) as replied, sum(case when status = ? then 1 else 0 end) as archived',
            ['new', 'replied', 'archived'],
        )->first();

        return ['inbox' => (int) $row->total - (int) $row->archived, 'new' => (int) $row->new, 'replied' => (int) $row->replied, 'archived' => (int) $row->archived, 'all' => (int) $row->total];
    }

    public function newCount(): int
    {
        return ContactMessage::query()->where('status', ContactMessageStatus::New->value)->count();
    }

    /** Opening a new message marks it read. */
    public function markRead(ContactMessage $message): void
    {
        if ($message->status === ContactMessageStatus::New) {
            $message->forceFill(['status' => ContactMessageStatus::Read, 'read_at' => now()])->save();
        }
    }

    public function reply(ContactMessage $message, string $body, Admin $by): ContactMessageReply
    {
        $reply = DB::transaction(function () use ($message, $body, $by): ContactMessageReply {
            $reply = new ContactMessageReply(['body' => trim($body)]);
            $reply->forceFill(['contact_message_id' => $message->id, 'admin_id' => $by->id])->save();
            $message->forceFill(['status' => ContactMessageStatus::Replied, 'read_at' => $message->read_at ?? now()])->save();

            return $reply;
        });

        $this->activity->admin('message.replied', "Replied to the message from {$message->email}", $message, [], $by);
        $message->notify(new SupportReplySent($message->subject, $message->name, $reply->body));

        return $reply;
    }

    public function archive(ContactMessage $message, bool $archived, Admin $by): ContactMessage
    {
        $message->forceFill(['status' => $archived ? ContactMessageStatus::Archived : ($message->replies()->exists() ? ContactMessageStatus::Replied : ContactMessageStatus::Read)])->save();
        $this->activity->admin($archived ? 'message.archived' : 'message.restored', ($archived ? 'Archived' : 'Restored')." the message from {$message->email}", $message, [], $by);

        return $message;
    }

    /** Moves the inquiry into a support ticket (once). */
    public function convertToTicket(ContactMessage $message, Admin $by): SupportTicket
    {
        if ($message->support_ticket_id !== null) {
            throw ValidationException::withMessages(['message' => 'This message is already a ticket.']);
        }

        return DB::transaction(function () use ($message, $by): SupportTicket {
            $ticket = $this->tickets->open([
                'name' => $message->name,
                'email' => $message->email,
                'subject' => $message->subject,
                'message' => $message->message,
            ], $by);

            $message->forceFill(['support_ticket_id' => $ticket->id, 'status' => ContactMessageStatus::Archived, 'read_at' => $message->read_at ?? now()])->save();

            return $ticket;
        });
    }

    public function delete(ContactMessage $message, Admin $by): void
    {
        $message->delete();
        $this->activity->admin('message.deleted', "Deleted the message from {$message->email}", null, [], $by);
    }
}
