<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AccountType;
use App\Enums\TeamRole;
use App\Models\Admin;
use App\Models\BusinessAccount;
use App\Models\Language;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\DocumentTypeSeeder;
use Database\Seeders\FaqSeeder;
use Database\Seeders\HomepageContentSeeder;
use Database\Seeders\LanguageSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SolutionsContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Business accounts are switched off by default (config/features.php): no routes, no UI, no business behaviour. */
class BusinessAccountsDisabledTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['features.business_accounts' => false]);
        Storage::fake('local');
        Notification::fake();
    }

    public function test_business_routes_answer_404_for_customers_and_admins(): void
    {
        $owner = User::factory()->business()->create();

        $this->actingAs($owner, 'web');
        $this->put(route('account.team.company'), ['name' => 'Acme'])->assertNotFound();
        $this->post(route('account.team.invite'), ['email' => 'new@acme.test', 'role' => 'member'])->assertNotFound();
        $this->post(route('account.team.leave'))->assertNotFound();
        $this->get(route('account.team.join', str_repeat('a', 48)))->assertNotFound();
        $this->get(route('account.profile'))->assertOk()->assertSee('Profile &amp; security', false)->assertDontSee('Invite a teammate')->assertDontSee('Ordering for a company?');

        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = Admin::factory()->role('super-admin')->create();
        $this->actingAs($admin, 'admin');
        $this->get(route('admin.business-accounts.index'))->assertNotFound();
        $this->get(route('admin.business-accounts.create'))->assertNotFound();
        $this->post(route('admin.business-accounts.store'), ['name' => 'Acme'])->assertNotFound();
        $this->get(route('admin.business-accounts.show', $owner->business_account_id))->assertNotFound();
        $this->post(route('admin.invoices.generate'), ['month' => now()->subMonth()->format('Y-m')])->assertNotFound();
        $this->get(route('admin.customers.index'))->assertOk()->assertDontSee(route('admin.business-accounts.index'));
        $this->get(route('admin.invoices.index'))->assertOk()->assertDontSee('Issue monthly invoices');
    }

    public function test_sign_up_is_always_personal(): void
    {
        $this->get('/register')->assertOk()->assertDontSee('id="typeBusiness"', false)->assertDontSee('id="companyField"', false);
        $this->post('/register', [
            'account_type' => 'business', 'company' => 'Meridian Law', 'first_name' => 'Maria', 'last_name' => 'Torres',
            'email' => 'maria@example.com', 'password' => 'Secret123', 'password_confirmation' => 'Secret123', 'terms' => '1',
        ])->assertRedirect(route('verification.notice'));

        $user = User::query()->sole();
        $this->assertSame(AccountType::Personal, $user->account_type);
        $this->assertNull($user->company_name);
        $this->assertNull($user->business_account_id);
        $this->assertSame(0, BusinessAccount::query()->count());
    }

    public function test_an_existing_team_gets_no_team_access_business_rates_or_monthly_invoice(): void
    {
        $spanish = Language::query()->create(['name_en' => 'Spanish', 'name_native' => 'Español', 'code' => 'es', 'is_active' => true]);
        $english = Language::query()->create(['name_en' => 'English', 'name_native' => 'English', 'code' => 'en', 'is_active' => true]);
        $owner = User::factory()->business()->create();
        $owner->businessAccount->forceFill(['page_rate_cents' => 1800, 'net_terms' => true, 'net_terms_days' => 30])->save();
        $member = User::factory()->create();
        $member->forceFill(['business_account_id' => $owner->business_account_id, 'team_role' => TeamRole::Member])->save();
        $memberOrder = Order::factory()->forUser($member)->create(['source_language_id' => $spanish->id, 'target_language_id' => $english->id]);

        $this->assertFalse($owner->refresh()->managesTeam());
        $this->actingAs($owner, 'web')->get(route('account.orders.show', $memberOrder))->assertNotFound();
        $this->get('/order')->assertOk()->assertDontSee('Monthly invoice');

        $pdf = UploadedFile::fake()->createWithContent('a.pdf', "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << >>\n%%EOF\n");
        $form = [
            'service' => 'certified', 'source_language_id' => $spanish->id, 'target_language_id' => $english->id, 'purpose' => 'immigration',
            'files' => [$pdf], 'pages' => [2], 'full_name' => 'Ken Ito', 'email' => 'ken@acme.test', 'terms' => '1',
        ];
        $this->post('/order', [...$form, 'payment' => 'invoice'], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('payment');
        $this->post('/quote', ['service' => 'certified', 'pages' => 2], ['Accept' => 'application/json'])->assertOk()->assertJsonMissing(['note' => 'Business rate']);
    }

    public function test_public_pages_hide_business_account_content(): void
    {
        $this->seed([LanguageSeeder::class, DocumentTypeSeeder::class, HomepageContentSeeder::class, FaqSeeder::class, SolutionsContentSeeder::class]);

        foreach (['/', '/pricing', '/about', '/use-cases', '/industries', '/refund-policy', '/contact', '/register'] as $url) {
            $this->get($url)->assertOk()
                ->assertDontSee('Business Accounts')
                ->assertDontSee('Business accounts')
                ->assertDontSee('business account')
                ->assertDontSee('Business teams welcome');
        }

        $this->get('/pricing')->assertDontSee('Talk to sales')->assertDontSee('Lower rates as your volume grows');
        $this->get('/contact')->assertDontSee('<option value="business">', false);
    }
}
