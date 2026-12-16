<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Support;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Support\MessageIndexRequest;
use App\Http\Requests\Admin\Support\ReplyMessageRequest;
use App\Models\ContactMessage;
use App\Services\Support\ContactMessageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ContactMessageController extends Controller
{
    public function __construct(private readonly ContactMessageService $messages) {}

    public function index(MessageIndexRequest $request): View
    {
        Gate::forUser($request->user('admin'))->authorize('viewAny', ContactMessage::class);

        return view('admin.messages.index', [
            'messages' => $this->messages->paginate($request->filters()),
            'counts' => $this->messages->counts(),
            'filters' => $request->filters(),
            'tabs' => ContactMessageService::TABS,
        ]);
    }

    public function show(Request $request, ContactMessage $message): View
    {
        Gate::forUser($request->user('admin'))->authorize('view', $message);
        $this->messages->markRead($message);
        $message->load(['replies.admin:id,name', 'ticket:id,number']);

        return view('admin.messages.show', ['inquiry' => $message]);
    }

    public function reply(ReplyMessageRequest $request, ContactMessage $message): RedirectResponse
    {
        $this->messages->reply($message, (string) $request->validated('body'), $request->user('admin'));

        return to_route('admin.messages.show', $message)->with('status', 'Reply sent.');
    }

    public function archive(Request $request, ContactMessage $message): RedirectResponse
    {
        Gate::forUser($request->user('admin'))->authorize('update', $message);
        $archive = $request->boolean('archived', true);
        $this->messages->archive($message, $archive, $request->user('admin'));

        return back()->with('status', $archive ? 'Message archived.' : 'Message moved back to the inbox.');
    }

    public function convert(Request $request, ContactMessage $message): RedirectResponse
    {
        Gate::forUser($request->user('admin'))->authorize('update', $message);
        $ticket = $this->messages->convertToTicket($message, $request->user('admin'));

        return to_route('admin.tickets.show', $ticket)->with('status', "Ticket {$ticket->number} created from the message.");
    }

    public function destroy(Request $request, ContactMessage $message): RedirectResponse
    {
        Gate::forUser($request->user('admin'))->authorize('delete', $message);
        $this->messages->delete($message, $request->user('admin'));

        return to_route('admin.messages.index')->with('status', 'Message deleted.');
    }
}
