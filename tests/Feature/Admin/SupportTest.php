<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\ContactMessageStatus;
use App\Enums\TicketStatus;
use App\Models\ContactMessage;
use App\Models\Role;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\Support\SupportReplySent;
use Illuminate\Support\Facades\Notification;

class SupportTest extends AdminTestCase
{
    public function test_contact_form_stores_inquiries_and_blocks_bots(): void
    {
        $this->postJson('/contact', ['name' => 'Sofia', 'email' => 'Sofia@Example.com', 'subject' => 'Quote', 'message' => 'I need a birth certificate translated.'])
            ->assertCreated();

        $message = ContactMessage::query()->sole();
        $this->assertSame('sofia@example.com', $message->email);
        $this->assertSame(ContactMessageStatus::New, $message->status);

        $this->postJson('/contact', ['name' => 'Bot', 'email' => 'b@x.co', 'subject' => 'x', 'message' => 'spam spam spam', 'website' => 'http://spam'])->assertUnprocessable();
        $this->postJson('/contact', ['name' => '', 'email' => 'nope', 'subject' => '', 'message' => 'short'])->assertJsonValidationErrors(['name', 'email', 'subject', 'message']);
        $this->assertSame(1, ContactMessage::query()->count());
    }

    public function test_messages_inbox_reply_archive_convert_and_delete(): void
    {
        Notification::fake();
        $message = ContactMessage::query()->create(['name' => 'Sofia', 'email' => 'sofia@example.com', 'subject' => 'Quote <b>', 'message' => 'Hello <script>x</script>']);
        $this->actingAs($this->admin(Role::SUPPORT_REVIEWER), 'admin');

        $this->get('/admin/messages')->assertOk()->assertSee('Sofia')->assertDontSee('<script>x</script>', false);
        $this->get("/admin/messages/{$message->id}")->assertOk()->assertSee('Hello &lt;script&gt;', false);
        $this->assertSame(ContactMessageStatus::Read, $message->fresh()->status);

        $this->post("/admin/messages/{$message->id}/reply", ['body' => ''])->assertSessionHasErrors('body');
        $this->post("/admin/messages/{$message->id}/reply", ['body' => "Thanks!\n\nWe'll quote today."])->assertRedirect();
        $this->assertSame(ContactMessageStatus::Replied, $message->fresh()->status);
        Notification::assertSentTo($message, SupportReplySent::class);

        $this->post("/admin/messages/{$message->id}/archive", ['archived' => '1'])->assertRedirect();
        $this->assertSame(ContactMessageStatus::Archived, $message->fresh()->status);
        $this->get('/admin/messages')->assertDontSee('sofia@example.com');
        $this->post("/admin/messages/{$message->id}/archive", ['archived' => '0']);
        $this->assertSame(ContactMessageStatus::Replied, $message->fresh()->status);

        $this->post("/admin/messages/{$message->id}/convert")->assertRedirect();
        $ticket = SupportTicket::query()->sole();
        $this->assertSame($ticket->id, $message->fresh()->support_ticket_id);
        $this->assertSame('Hello <script>x</script>', $ticket->replies()->first()->body);
        $this->post("/admin/messages/{$message->id}/convert")->assertSessionHasErrors('message');
        $this->assertSame(1, SupportTicket::query()->count());

        $this->delete("/admin/messages/{$message->id}")->assertRedirect('/admin/messages');
        $this->assertModelMissing($message);
    }

    public function test_ticket_lifecycle_replies_notes_and_assignment(): void
    {
        Notification::fake();
        $customer = User::factory()->create(['email' => 'cust@example.com']);
        $agent = $this->admin(Role::SUPPORT_REVIEWER);
        $this->actingAs($agent, 'admin');

        $this->get('/admin/tickets/create')->assertOk();
        $this->post('/admin/tickets', ['name' => 'Cust', 'email' => 'CUST@example.com', 'subject' => 'Late order', 'message' => 'Where is it?', 'priority' => 'high', 'order_number' => 'BT-000000'])
            ->assertSessionHasErrors('order_number');
        $this->post('/admin/tickets', ['name' => 'Cust', 'email' => 'CUST@example.com', 'subject' => 'Late order', 'message' => 'Following up on your order.', 'priority' => 'high'])
            ->assertRedirect();

        $ticket = SupportTicket::query()->sole();
        $this->assertMatchesRegularExpression('/^TKT-\d{6}$/', $ticket->number);
        $this->assertSame($customer->id, $ticket->user_id);
        $this->assertSame(TicketStatus::Open, $ticket->status);
        Notification::assertSentTo($ticket, SupportReplySent::class);

        $this->get('/admin/tickets')->assertOk()->assertSee($ticket->number);
        $this->get('/admin/tickets?tab=unassigned')->assertOk()->assertSee($ticket->number);
        $this->get("/admin/tickets/{$ticket->number}")->assertOk()->assertSee('Following up on your order.');

        // Internal note: not emailed, status unchanged.
        Notification::fake();
        $this->post("/admin/tickets/{$ticket->number}/reply", ['body' => 'Checking with the linguist', 'is_internal' => '1'])->assertRedirect();
        Notification::assertNothingSent();
        $this->assertSame(TicketStatus::Open, $ticket->fresh()->status);

        // Public reply: emailed, waits for the customer, self-assigned.
        $this->post("/admin/tickets/{$ticket->number}/reply", ['body' => 'It ships today.'])->assertRedirect();
        Notification::assertSentTo($ticket, SupportReplySent::class);
        $ticket->refresh();
        $this->assertSame(TicketStatus::Pending, $ticket->status);
        $this->assertSame($agent->id, $ticket->assigned_admin_id);
        $this->get('/admin/tickets?tab=mine')->assertSee($ticket->number);

        $this->patch("/admin/tickets/{$ticket->number}", ['status' => 'resolved', 'priority' => 'low', 'assigned_admin_id' => ''])->assertRedirect();
        $ticket->refresh();
        $this->assertSame(TicketStatus::Resolved, $ticket->status);
        $this->assertNotNull($ticket->closed_at);
        $this->assertNull($ticket->assigned_admin_id);
        $this->patch("/admin/tickets/{$ticket->number}", ['status' => 'bogus', 'priority' => 'low'])->assertSessionHasErrors('status');

        $this->assertSame(3, $ticket->replies()->count());
        foreach (['ticket.opened', 'ticket.note_added', 'ticket.replied', 'ticket.updated'] as $event) {
            $this->assertDatabaseHas('activity_logs', ['event' => $event]);
        }
    }

    public function test_support_needs_support_permissions(): void
    {
        $role = Role::query()->create(['name' => 'Finance only', 'slug' => 'finance-only']);
        $this->actingAs($this->admin('finance-only'), 'admin');
        $message = ContactMessage::query()->create(['name' => 'A', 'email' => 'a@b.co', 'subject' => 'S', 'message' => 'Message']);

        $this->get('/admin/tickets')->assertForbidden();
        $this->get('/admin/messages')->assertForbidden();
        $this->get("/admin/messages/{$message->id}")->assertForbidden();
        $this->post("/admin/messages/{$message->id}/reply", ['body' => 'x'])->assertForbidden();
        $this->post('/admin/tickets', ['name' => 'A', 'email' => 'a@b.co', 'subject' => 'S', 'message' => 'M', 'priority' => 'low'])->assertForbidden();
        $this->assertNotNull($role);
    }
}
