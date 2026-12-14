<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\AssignmentStatus;
use App\Enums\LinguistApplicationStatus;
use App\Enums\LinguistStatus;
use App\Enums\OrderFileKind;
use App\Enums\PayoutMethod;
use App\Enums\PayoutStatus;
use App\Enums\ServiceType;
use App\Models\Assignment;
use App\Models\Language;
use App\Models\Linguist;
use App\Models\LinguistApplication;
use App\Models\LinguistPayout;
use App\Models\Order;
use App\Models\OrderFile;
use App\Models\Role;
use App\Notifications\Linguist\ApplicationApproved;
use App\Notifications\Linguist\ApplicationRejected;
use App\Notifications\Linguist\AssignmentOffered;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

class LinguistsTest extends AdminTestCase
{
    private Language $spanish;

    private Language $english;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Notification::fake();
        $this->spanish = Language::query()->create(['name_en' => 'Spanish', 'name_native' => 'Español', 'code' => 'es', 'is_active' => true]);
        $this->english = Language::query()->create(['name_en' => 'English', 'name_native' => 'English', 'code' => 'en', 'is_active' => true]);
    }

    // ---------------------------------------------------------------- Applications

    public function test_the_translator_page_takes_an_application_and_stores_the_cv_privately(): void
    {
        $this->get('/translator')->assertOk()->assertSee('name="cv"', false)->assertSee('Spanish');

        $response = $this->postJson('/translator/apply', $this->applicationForm())
            ->assertCreated()
            ->assertJsonPath('first_name', 'Ana')
            ->assertJsonPath('email', 'ana@example.com');

        $application = LinguistApplication::query()->sole();
        $this->assertSame($response->json('reference'), $application->reference);
        $this->assertSame(LinguistApplicationStatus::Pending, $application->status);
        $this->assertSame([['source_language_id' => $this->spanish->id, 'target_language_id' => $this->english->id]], $application->language_pairs);
        Storage::disk('local')->assertExists($application->cv_path);
        $this->assertStringNotContainsString('my-cv', $application->cv_path);

        // One open application per email.
        $this->postJson('/translator/apply', $this->applicationForm())->assertJsonValidationErrors('email');
    }

    public function test_an_application_needs_a_real_pair_a_pdf_or_word_cv_and_consent(): void
    {
        $this->postJson('/translator/apply', $this->applicationForm([
            'pairs' => [['source_language_id' => $this->english->id, 'target_language_id' => $this->english->id]],
            'cv' => UploadedFile::fake()->createWithContent('cv.php', '<?php echo 1;'),
            'consent' => null,
        ]))->assertJsonValidationErrors(['pairs.0.target_language_id', 'cv', 'consent']);

        $this->assertSame(0, LinguistApplication::query()->count());
    }

    public function test_approving_an_application_creates_the_linguist_and_emails_a_set_password_link(): void
    {
        $this->postJson('/translator/apply', $this->applicationForm())->assertCreated();
        $application = LinguistApplication::query()->sole();
        $this->actingAs($this->admin(Role::MANAGER), 'admin');

        $this->get('/admin/linguist-applications')->assertOk()->assertSee('Ana Lopez');
        $this->get("/admin/linguist-applications/{$application->reference}")->assertOk()->assertSee('Approve and email');
        $this->get("/admin/linguist-applications/{$application->reference}/cv")->assertOk();

        $this->post("/admin/linguist-applications/{$application->reference}/approve", ['note' => 'Strong CV'])->assertRedirect();

        $linguist = Linguist::query()->where('email', 'ana@example.com')->sole();
        $this->assertSame(LinguistStatus::Approved, $linguist->status);
        $this->assertSame([$this->spanish->id.'-'.$this->english->id], $linguist->languagePairs->map(fn ($p) => $p->source_language_id.'-'.$p->target_language_id)->all());
        $this->assertSame(LinguistApplicationStatus::Approved, $application->fresh()->status);
        Notification::assertSentTo($linguist, ApplicationApproved::class);

        // Already decided: no second decision.
        $this->post("/admin/linguist-applications/{$application->reference}/reject", ['note' => 'x'])->assertForbidden();
    }

    public function test_rejecting_needs_a_reason_and_can_email_the_applicant(): void
    {
        $this->postJson('/translator/apply', $this->applicationForm())->assertCreated();
        $application = LinguistApplication::query()->sole();
        $this->actingAs($this->admin(), 'admin');

        $this->post("/admin/linguist-applications/{$application->reference}/reject", ['note' => ''])->assertSessionHasErrors('note');
        $this->post("/admin/linguist-applications/{$application->reference}/reject", ['note' => 'Not enough experience', 'notify' => '1'])->assertRedirect('/admin/linguist-applications');

        $this->assertSame(LinguistApplicationStatus::Rejected, $application->fresh()->status);
        $this->assertSame(0, Linguist::query()->count());
        Notification::assertSentOnDemand(ApplicationRejected::class);
    }

    public function test_a_support_reviewer_can_read_applications_but_not_decide_them(): void
    {
        $this->postJson('/translator/apply', $this->applicationForm())->assertCreated();
        $application = LinguistApplication::query()->sole();
        $this->actingAs($this->admin(Role::SUPPORT_REVIEWER), 'admin');

        $this->get("/admin/linguist-applications/{$application->reference}")->assertOk()->assertDontSee('Approve and email');
        $this->post("/admin/linguist-applications/{$application->reference}/approve")->assertForbidden();
        $this->get('/admin/linguist-payouts/create?linguist=1')->assertForbidden();
    }

    // ---------------------------------------------------------------- Linguist profiles

    public function test_admins_set_rates_capacity_nda_and_pairs(): void
    {
        $linguist = $this->linguist();
        $this->actingAs($this->admin(), 'admin');

        $this->get('/admin/linguists')->assertOk()->assertSee($linguist->email);
        $this->get("/admin/linguists/{$linguist->id}/edit")->assertOk();

        $this->put("/admin/linguists/{$linguist->id}", [
            'first_name' => 'Maria', 'last_name' => 'Ruiz',
            'pairs' => [['source_language_id' => $this->english->id, 'target_language_id' => $this->spanish->id]],
            'specializations' => ['legal', 'medical'],
            'weekly_capacity_pages' => '40',
            'page_rate' => '12.50', 'word_rate' => '0.045',
            'nda_signed' => '1', 'is_available' => '1',
        ])->assertRedirect("/admin/linguists/{$linguist->id}")->assertSessionHasNoErrors();

        $linguist->refresh();
        $this->assertSame(125_000, $linguist->page_rate_micros);
        $this->assertSame(450, $linguist->word_rate_micros);
        $this->assertSame(40, $linguist->weekly_capacity_pages);
        $this->assertTrue($linguist->hasSignedNda());
        $this->assertSame(['legal', 'medical'], $linguist->specializations);
        $this->assertSame([$this->english->id], $linguist->languagePairs->pluck('source_language_id')->all());

        $this->get("/admin/linguists/{$linguist->id}")->assertOk()->assertSee('$12.5')->assertSee('English → Spanish');
    }

    // ---------------------------------------------------------------- Assignment workflow

    public function test_a_certified_assignment_goes_from_offer_to_paid(): void
    {
        $linguist = $this->linguist();
        $order = Order::factory()->create(['service_type' => ServiceType::Certified, 'quantity' => 3]);
        $admin = $this->admin(Role::MANAGER);

        // Admin assigns with a source file; the linguist's own page rate is used.
        $this->actingAs($admin, 'admin')->post('/admin/assignments', [
            'order' => $order->number,
            'linguist_id' => $linguist->id,
            'source_language_id' => $this->spanish->id,
            'target_language_id' => $this->english->id,
            'units' => '3',
            'due_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'source_files' => [$this->pdf('passport.pdf')],
        ])->assertSessionHasNoErrors();

        $assignment = Assignment::query()->sole();
        $this->assertSame(AssignmentStatus::Offered, $assignment->status);
        $this->assertSame(3600, $assignment->payout_cents); // 3 pages × $12
        Notification::assertSentTo($linguist, AssignmentOffered::class);
        $source = OrderFile::query()->where('kind', OrderFileKind::Source->value)->sole();
        $this->get("/admin/assignments/{$assignment->id}")->assertOk()->assertSee('passport.pdf');

        // Linguist accepts, starts and downloads the source file.
        $this->actingAs($linguist, 'linguist');
        $this->get('/linguist/assignments?tab=offered')->assertOk()->assertSee($order->number);
        $this->post("/linguist/assignments/{$assignment->id}/accept")->assertRedirect();
        $this->post("/linguist/assignments/{$assignment->id}/start")->assertRedirect();
        $this->get("/linguist/files/{$source->uuid}")->assertOk();

        // Certified: a translation alone is not enough.
        $this->post("/linguist/assignments/{$assignment->id}/files", ['kind' => 'translation', 'file' => $this->pdf('translation.pdf')])->assertSessionHasNoErrors();
        $this->post("/linguist/assignments/{$assignment->id}/deliver")->assertSessionHasErrors('assignment');
        $this->post("/linguist/assignments/{$assignment->id}/files", ['kind' => 'certificate', 'file' => $this->pdf('certificate.pdf')])->assertSessionHasNoErrors();
        $this->post("/linguist/assignments/{$assignment->id}/deliver")->assertSessionHasNoErrors();
        $this->assertSame(AssignmentStatus::Delivered, $assignment->fresh()->status);

        // Admin asks for a revision, the linguist redelivers, admin approves.
        $this->actingAs($admin, 'admin')->post("/admin/assignments/{$assignment->id}/revision", ['body' => 'Fix the date of birth', 'from_customer' => '1'])->assertSessionHasNoErrors();
        $this->actingAs($linguist, 'linguist')->get("/linguist/assignments/{$assignment->id}")->assertOk()->assertSee('Fix the date of birth');
        $this->post("/linguist/assignments/{$assignment->id}/deliver")->assertSessionHasNoErrors();
        $this->actingAs($admin, 'admin')->post("/admin/assignments/{$assignment->id}/complete")->assertSessionHasNoErrors();
        $this->assertSame(AssignmentStatus::Completed, $assignment->fresh()->status);

        // Payout: create, then mark paid.
        $this->get('/admin/linguist-payouts')->assertOk()->assertSee('$36.00');
        $this->get("/admin/linguist-payouts/create?linguist={$linguist->id}")->assertOk();
        $this->post('/admin/linguist-payouts', ['linguist_id' => $linguist->id, 'assignments' => [$assignment->id]])->assertSessionHasNoErrors();
        $payout = LinguistPayout::query()->sole();
        $this->assertSame(3600, $payout->amount_cents);
        $this->assertSame(PayoutMethod::PayPal, $payout->method);

        $this->actingAs($linguist, 'linguist')->get('/linguist/payouts')->assertOk()->assertSee('Pending');

        $this->actingAs($admin, 'admin')->post("/admin/linguist-payouts/{$payout->reference}/paid", ['paid_reference' => ''])->assertSessionHasErrors('paid_reference');
        $this->post("/admin/linguist-payouts/{$payout->reference}/paid", ['paid_reference' => 'PP-778899'])->assertSessionHasNoErrors();
        $this->assertSame(PayoutStatus::Paid, $payout->fresh()->status);

        $this->actingAs($linguist, 'linguist')->get('/linguist/payouts')->assertOk()->assertSee('PP-778899');
        $this->get('/linguist/dashboard')->assertOk()->assertSee('$36.00');

        // Completed: the source file is no longer downloadable.
        $this->get("/linguist/files/{$source->uuid}")->assertForbidden();
    }

    public function test_a_linguist_cannot_reach_another_linguists_assignment_or_files(): void
    {
        $owner = $this->linguist();
        $other = $this->linguist(['email' => 'other@example.com']);
        $assignment = $this->offer($owner);
        $source = app(\App\Services\Orders\OrderFileService::class)->store($assignment->order, $this->pdf('secret.pdf'), OrderFileKind::Source, $this->admin());

        $this->actingAs($other, 'linguist');
        $this->get("/linguist/assignments/{$assignment->id}")->assertForbidden();
        $this->post("/linguist/assignments/{$assignment->id}/accept")->assertForbidden();
        $this->post("/linguist/assignments/{$assignment->id}/decline", ['reason' => 'x'])->assertForbidden();
        $this->post("/linguist/assignments/{$assignment->id}/files", ['kind' => 'translation', 'file' => $this->pdf('x.pdf')])->assertForbidden();
        $this->get("/linguist/files/{$source->uuid}")->assertForbidden();
        $this->get('/linguist/assignments')->assertOk()->assertDontSee($assignment->order->number);

        // The owner can, and loses access once the offer is declined.
        $this->actingAs($owner, 'linguist')->get("/linguist/files/{$source->uuid}")->assertOk();
        $this->post("/linguist/assignments/{$assignment->id}/decline", ['reason' => 'Fully booked'])->assertRedirect('/linguist/assignments');
        $this->get("/linguist/files/{$source->uuid}")->assertForbidden();
    }

    public function test_assigning_needs_the_language_pair_and_a_future_deadline(): void
    {
        $linguist = $this->linguist();
        $order = Order::factory()->create();
        $this->actingAs($this->admin(), 'admin');

        $this->post('/admin/assignments', [
            'order' => $order->number, 'linguist_id' => $linguist->id,
            'source_language_id' => $this->english->id, 'target_language_id' => $this->spanish->id,
            'units' => '2', 'due_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('linguist_id');

        $this->post('/admin/assignments', [
            'order' => $order->number, 'linguist_id' => $linguist->id,
            'source_language_id' => $this->spanish->id, 'target_language_id' => $this->english->id,
            'units' => '2', 'due_at' => now()->subDay()->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('due_at');

        $this->assertSame(0, Assignment::query()->count());
    }

    // ---------------------------------------------------------------- Portal

    public function test_portal_pages_profile_availability_and_payout_method(): void
    {
        $linguist = $this->linguist();
        $this->actingAs($linguist, 'linguist');

        $this->get('/linguist')->assertRedirect('/linguist/dashboard');
        $this->get('/linguist/dashboard')->assertOk()->assertSee('Weekly capacity');
        $this->get('/linguist/assignments')->assertOk();
        $this->get('/linguist/payouts')->assertOk()->assertSee('Payout method');
        $this->get('/linguist/profile')->assertOk()->assertSee('Spanish');

        $this->put('/linguist/profile', [
            'pairs' => [['source_language_id' => $this->spanish->id, 'target_language_id' => $this->english->id], ['source_language_id' => $this->english->id, 'target_language_id' => $this->spanish->id]],
            'weekly_capacity_pages' => '25',
            'phone' => '+1 555 0100',
        ])->assertRedirect('/linguist/profile')->assertSessionHasNoErrors();
        $this->assertSame(2, $linguist->languagePairs()->count());
        $this->assertSame(25, $linguist->fresh()->weekly_capacity_pages);

        $this->post('/linguist/availability', ['is_available' => '0'])->assertRedirect();
        $this->assertFalse($linguist->fresh()->is_available);

        // Changing where the money goes needs the password.
        $this->put('/linguist/payouts/method', ['payout_method' => 'bank', 'current_password' => 'wrong', 'details' => ['account_name' => 'M R']])
            ->assertSessionHasErrors(['current_password', 'details.bank_name', 'details.account_number']);
        $this->put('/linguist/payouts/method', [
            'payout_method' => 'bank', 'current_password' => 'Password123456',
            'details' => ['account_name' => 'Maria Ruiz', 'bank_name' => 'First Bank', 'account_number' => 'GB00 1234', 'swift' => 'FBNKGB2L', 'bank_country' => 'UK'],
        ])->assertSessionHasNoErrors();

        $linguist->refresh();
        $this->assertSame(PayoutMethod::Bank, $linguist->payout_method);
        $this->assertSame('GB00 1234', $linguist->payout_details['account_number']);
        $this->assertStringNotContainsString('GB00 1234', (string) \Illuminate\Support\Facades\DB::table('linguists')->where('id', $linguist->id)->value('payout_details'));
    }

    public function test_admin_list_pages_render(): void
    {
        $linguist = $this->linguist();
        $this->offer($linguist);
        $this->actingAs($this->admin(), 'admin');

        foreach (['/admin/linguists', '/admin/linguist-applications', '/admin/assignments', '/admin/assignments?status=all', '/admin/assignments/create', '/admin/linguist-payouts'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    // ---------------------------------------------------------------- helpers

    /** @return array<string, mixed> */
    private function applicationForm(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'Ana Lopez',
            'email' => 'ana@example.com',
            'country' => 'Spain',
            'pairs' => [['source_language_id' => $this->spanish->id, 'target_language_id' => $this->english->id]],
            'experience' => '6_10',
            'weekly_hours' => '20',
            'specializations' => ['legal'],
            'cv' => $this->pdf('my-cv.pdf'),
            'consent' => '1',
        ], $overrides);
    }

    private function pdf(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << >>\n%%EOF\n");
    }

    private function linguist(array $attributes = []): Linguist
    {
        $linguist = Linguist::factory()->status(LinguistStatus::Approved)->create($attributes);
        $linguist->forceFill([
            'page_rate_micros' => 120_000,
            'word_rate_micros' => 400,
            'weekly_capacity_pages' => 30,
            'is_available' => true,
            'payout_method' => PayoutMethod::PayPal,
            'payout_details' => ['email' => 'pay@example.com'],
        ])->save();
        $linguist->languagePairs()->create(['source_language_id' => $this->spanish->id, 'target_language_id' => $this->english->id]);

        return $linguist;
    }

    private function offer(Linguist $linguist): Assignment
    {
        return app(\App\Services\Linguist\AssignmentService::class)->assign(
            Order::factory()->create(),
            $linguist,
            ['source_language_id' => $this->spanish->id, 'target_language_id' => $this->english->id, 'units' => 2, 'rate' => null, 'due_at' => now()->addDays(3), 'instructions' => null],
            [],
            $this->admin(),
        );
    }
}
