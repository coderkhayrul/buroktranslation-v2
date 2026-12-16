<?php

declare(strict_types=1);

namespace App\Services\Support;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Admin;
use App\Models\Order;
use App\Models\SupportTicket;
use App\Models\SupportTicketReply;
use App\Models\User;
use App\Notifications\Support\SupportReplySent;
use App\Services\ActivityLog\ActivityLogService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Support tickets: a thread of public replies (emailed to the customer) and internal notes (staff only).
 * Replying moves an open ticket to "waiting for customer"; resolving or closing stamps closed_at.
 */
class TicketService
{
    public const TABS = ['active' => 'Active', 'open' => 'Open', 'pending' => 'Waiting', 'mine' => 'Assigned to me', 'unassigned' => 'Unassigned', 'resolved' => 'Resolved', 'closed' => 'Closed', 'all' => 'All'];

    public function __construct(private readonly ActivityLogService $activity) {}

    /** @param array{q: ?string, tab: string, priority: ?string} $filters */
    public function paginate(array $filters, Admin $viewer, int $perPage = 25): LengthAwarePaginator
    {
        return SupportTicket::query()
            ->with(['assignee:id,name', 'user:id,first_name,last_name,email', 'order:id,number'])
            ->withCount('replies')
            ->when($filters['tab'] === 'active', fn (Builder $q) => $q->whereIn('status', [TicketStatus::Open->value, TicketStatus::Pending->value]))
            ->when(in_array($filters['tab'], ['open', 'pending', 'resolved', 'closed'], true), fn (Builder $q) => $q->where('status', $filters['tab']))
            ->when($filters['tab'] === 'mine', fn (Builder $q) => $q->where('assigned_admin_id', $viewer->id)->whereIn('status', [TicketStatus::Open->value, TicketStatus::Pending->value]))
            ->when($filters['tab'] === 'unassigned', fn (Builder $q) => $q->whereNull('assigned_admin_id')->whereIn('status', [TicketStatus::Open->value, TicketStatus::Pending->value]))
            ->when($filters['priority'], fn (Builder $q, string $p) => $q->where('priority', $p))
            ->when($filters['q'], function (Builder $q, string $term): void {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(fn (Builder $inner) => $inner->where('number', 'like', $like)->orWhere('subject', 'like', $like)->orWhere('email', 'like', $like)->orWhere('name', 'like', $like));
            })
            ->orderByRaw("case priority when 'urgent' then 0 when 'high' then 1 when 'normal' then 2 else 3 end")
            ->latest('updated_at')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** @return array<string, int> */
    public function counts(Admin $viewer): array
    {
        $active = [TicketStatus::Open->value, TicketStatus::Pending->value];
        $row = SupportTicket::query()->toBase()->selectRaw(
            'count(*) as total,
             sum(case when status = ? then 1 else 0 end) as open,
             sum(case when status = ? then 1 else 0 end) as pending,
             sum(case when status = ? then 1 else 0 end) as resolved,
             sum(case when status = ? then 1 else 0 end) as closed,
             sum(case when status in (?, ?) and assigned_admin_id = ? then 1 else 0 end) as mine,
             sum(case when status in (?, ?) and assigned_admin_id is null then 1 else 0 end) as unassigned',
            ['open', 'pending', 'resolved', 'closed', ...$active, $viewer->id, ...$active],
        )->first();

        return [
            'active' => (int) $row->open + (int) $row->pending,
            'open' => (int) $row->open,
            'pending' => (int) $row->pending,
            'mine' => (int) $row->mine,
            'unassigned' => (int) $row->unassigned,
            'resolved' => (int) $row->resolved,
            'closed' => (int) $row->closed,
            'all' => (int) $row->total,
        ];
    }

    public function openCount(): int
    {
        return SupportTicket::query()->where('status', TicketStatus::Open->value)->count();
    }

    /**
     * Open a ticket for a customer (from the admin, or from a contact message).
     *
     * @param  array{name: string, email: string, subject: string, message: string, priority?: string, order_number?: ?string}  $data
     */
    public function open(array $data, ?Admin $by = null, bool $notify = false): SupportTicket
    {
        $ticket = DB::transaction(function () use ($data, $by, $notify): SupportTicket {
            $ticket = new SupportTicket([
                'name' => $data['name'],
                'email' => mb_strtolower($data['email']),
                'subject' => $data['subject'],
                'priority' => $data['priority'] ?? TicketPriority::Normal->value,
            ]);
            $ticket->forceFill([
                'user_id' => User::query()->where('email', mb_strtolower($data['email']))->value('id'),
                'order_id' => filled($data['order_number'] ?? null) ? Order::query()->where('number', $data['order_number'])->value('id') : null,
                'last_reply_at' => now(),
            ])->save();

            $first = new SupportTicketReply(['body' => $data['message'], 'is_internal' => false]);
            $first->forceFill(['support_ticket_id' => $ticket->id, 'user_id' => $ticket->user_id, 'admin_id' => $notify ? $by?->id : null])->save();

            return $ticket;
        });

        $this->activity->admin('ticket.opened', "Opened ticket {$ticket->number}: {$ticket->subject}", $ticket, [], $by);

        if ($notify) {
            $ticket->notify(new SupportReplySent($ticket->subject, $ticket->name, $data['message'], $ticket->number));
        }

        return $ticket;
    }

    /** A public reply is emailed (queued); an internal note is not. */
    public function reply(SupportTicket $ticket, string $body, bool $internal, Admin $by, ?TicketStatus $status = null): SupportTicketReply
    {
        $reply = DB::transaction(function () use ($ticket, $body, $internal, $by, $status): SupportTicketReply {
            $reply = new SupportTicketReply(['body' => trim($body), 'is_internal' => $internal]);
            $reply->forceFill(['support_ticket_id' => $ticket->id, 'admin_id' => $by->id])->save();

            $next = $status ?? ($internal ? $ticket->status : ($ticket->status === TicketStatus::Open ? TicketStatus::Pending : $ticket->status));
            $ticket->forceFill([
                'status' => $next,
                'last_reply_at' => $internal ? $ticket->last_reply_at : now(),
                'assigned_admin_id' => $ticket->assigned_admin_id ?? $by->id,
                'closed_at' => $next->isActive() ? null : ($ticket->closed_at ?? now()),
            ])->save();

            return $reply;
        });

        $this->activity->admin($internal ? 'ticket.note_added' : 'ticket.replied', ($internal ? 'Added a note to ' : 'Replied to ')."ticket {$ticket->number}", $ticket, [], $by);

        if (! $internal) {
            $ticket->notify(new SupportReplySent($ticket->subject, $ticket->name, $reply->body, $ticket->number));
        }

        return $reply;
    }

    /** @param array{status: string, priority: string, assigned_admin_id: ?int} $data */
    public function update(SupportTicket $ticket, array $data, Admin $by): SupportTicket
    {
        $status = TicketStatus::from($data['status']);
        $ticket->forceFill([
            'status' => $status,
            'priority' => TicketPriority::from($data['priority']),
            'assigned_admin_id' => $data['assigned_admin_id'],
            'closed_at' => $status->isActive() ? null : ($ticket->closed_at ?? now()),
        ]);
        $changed = array_values(array_diff(array_keys($ticket->getDirty()), ['closed_at']));
        $ticket->save();

        if ($changed !== []) {
            $this->activity->admin('ticket.updated', "Updated ticket {$ticket->number}", $ticket, ['changed' => $changed, 'status' => $status->value], $by);
        }

        return $ticket;
    }
}
