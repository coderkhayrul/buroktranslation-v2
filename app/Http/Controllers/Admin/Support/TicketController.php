<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Support;

use App\Enums\TicketPriority;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Support\ReplyTicketRequest;
use App\Http\Requests\Admin\Support\StoreTicketRequest;
use App\Http\Requests\Admin\Support\TicketIndexRequest;
use App\Http\Requests\Admin\Support\UpdateTicketRequest;
use App\Models\Admin;
use App\Models\SupportTicket;
use App\Services\Support\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function __construct(private readonly TicketService $tickets) {}

    public function index(TicketIndexRequest $request): View
    {
        $admin = $request->user('admin');
        Gate::forUser($admin)->authorize('viewAny', SupportTicket::class);

        return view('admin.tickets.index', [
            'tickets' => $this->tickets->paginate($request->filters(), $admin),
            'counts' => $this->tickets->counts($admin),
            'filters' => $request->filters(),
            'tabs' => TicketService::TABS,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::forUser($request->user('admin'))->authorize('create', SupportTicket::class);

        return view('admin.tickets.create', ['priorities' => TicketPriority::cases()]);
    }

    public function store(StoreTicketRequest $request): RedirectResponse
    {
        $ticket = $this->tickets->open($request->ticketData(), $request->user('admin'), notify: true);

        return to_route('admin.tickets.show', $ticket)->with('status', "Ticket {$ticket->number} opened and emailed to the customer.");
    }

    public function show(Request $request, SupportTicket $ticket): View
    {
        Gate::forUser($request->user('admin'))->authorize('view', $ticket);
        $ticket->load(['replies.admin:id,name', 'replies.user:id,first_name,last_name', 'assignee:id,name', 'user:id,first_name,last_name,email', 'order:id,number']);

        return view('admin.tickets.show', [
            'ticket' => $ticket,
            'admins' => Admin::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function reply(ReplyTicketRequest $request, SupportTicket $ticket): RedirectResponse
    {
        $internal = $request->boolean('is_internal');
        $this->tickets->reply($ticket, (string) $request->validated('body'), $internal, $request->user('admin'), $request->nextStatus());

        return to_route('admin.tickets.show', $ticket)->with('status', $internal ? 'Note added.' : 'Reply sent.');
    }

    public function update(UpdateTicketRequest $request, SupportTicket $ticket): RedirectResponse
    {
        $this->tickets->update($ticket, $request->ticketData(), $request->user('admin'));

        return to_route('admin.tickets.show', $ticket)->with('status', 'Ticket updated.');
    }
}
