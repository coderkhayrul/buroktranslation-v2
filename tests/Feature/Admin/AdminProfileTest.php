<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Linguist;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLog\ActivityLogService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/** Topbar → My profile and Account settings: the signed-in admin's own account only. */
class AdminProfileTest extends AdminTestCase
{
    private const PASSWORD = 'Password123456'; // AdminFactory default

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_the_topbar_menu_and_my_profile_show_the_real_admin(): void
    {
        $admin = $this->admin(Role::MANAGER, ['name' => 'Nadia Karim', 'email' => 'nadia@burok.test']);
        $admin->forceFill(['job_title' => 'Operations lead', 'bio' => 'Runs the night shift.'])->save();
        app(ActivityLogService::class)->admin('order.note', 'Nadia added a note to BT-100200', null, [], $admin);

        $this->actingAs($admin, 'admin')->get('/admin')->assertOk()
            ->assertSee('<span class="ad-avatar" role="img" aria-label="Nadia Karim">NK</span>', false) // initials fallback
            ->assertSee('<small>Operations lead</small>', false)
            ->assertSee('nadia@burok.test')
            ->assertSee('href="'.route('admin.profile.show').'"', false)
            ->assertSee('href="'.route('admin.account.settings').'"', false);

        $this->get(route('admin.profile.show'))->assertOk()
            ->assertSee('Nadia Karim')
            ->assertSee('Operations lead')
            ->assertSee('Runs the night shift.')
            ->assertSee('Manager')
            ->assertSee('Nadia added a note to BT-100200')
            ->assertSee('href="'.route('admin.account.settings').'"', false);

        $this->get(route('admin.account.settings'))->assertOk()
            ->assertSee('action="'.route('admin.account.profile.update').'"', false)
            ->assertSee('action="'.route('admin.account.password.update').'"', false)
            ->assertSee('action="'.route('admin.account.sessions.logout').'"', false)
            ->assertSee('name="_token"', false);
    }

    public function test_an_admin_updates_their_own_profile_avatar_and_timezone(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'admin');

        $this->put(route('admin.account.profile.update'), [
            'name' => '  Omar Faruk ', 'email' => $admin->email, 'phone' => '+1 (212) 555-0199', 'job_title' => 'Support lead',
            'bio' => 'Hi.', 'timezone' => 'Asia/Dhaka', 'avatar' => UploadedFile::fake()->image('me.png', 200, 200),
        ])->assertRedirect(route('admin.account.settings'))->assertSessionHas('status', 'Profile saved.');

        $admin->refresh();
        $this->assertSame('Omar Faruk', $admin->name);
        $this->assertSame('+1 (212) 555-0199', $admin->phone);
        $this->assertSame('Asia/Dhaka', $admin->timezone);
        $this->assertStringStartsWith('admin-avatars/', $admin->avatar_path);
        $this->assertStringNotContainsString('me.png', $admin->avatar_path); // random name, never the client's
        Storage::disk('public')->assertExists($admin->avatar_path);

        // The timezone applies to the whole admin panel for this admin; the photo shows in the top bar.
        $this->get('/admin')->assertOk()->assertSee('src="'.$admin->avatarUrl().'"', false);
        $this->assertSame('Asia/Dhaka', config('app.display_timezone'));

        // A new photo replaces (and deletes) the old one; "remove" goes back to initials.
        $old = $admin->avatar_path;
        $this->put(route('admin.account.profile.update'), ['name' => 'Omar Faruk', 'email' => $admin->email, 'avatar' => UploadedFile::fake()->image('new.jpg', 120, 120)])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($old);
        $newer = $admin->refresh()->avatar_path;
        $this->put(route('admin.account.profile.update'), ['name' => 'Omar Faruk', 'email' => $admin->email, 'remove_avatar' => '1'])->assertSessionHasNoErrors();
        $this->assertNull($admin->refresh()->avatar_path);
        Storage::disk('public')->assertMissing($newer);

        // Role and status can't be changed from here.
        $this->put(route('admin.account.profile.update'), ['name' => 'Omar Faruk', 'email' => $admin->email, 'role_id' => $this->roleId(Role::SUPPORT_REVIEWER), 'is_active' => '0'])->assertSessionHasNoErrors();
        $this->assertSame($this->roleId(Role::SUPER_ADMIN), $admin->refresh()->role_id);
        $this->assertTrue($admin->is_active);
    }

    public function test_profile_validation_and_email_change_needs_the_current_password(): void
    {
        $taken = $this->admin(Role::SUPER_ADMIN, ['email' => 'taken@burok.test']);
        $admin = $this->admin(Role::SUPER_ADMIN, ['email' => 'me@burok.test']);
        $this->actingAs($admin, 'admin');

        $this->from(route('admin.account.settings'))->put(route('admin.account.profile.update'), [
            'name' => '', 'email' => $taken->email, 'phone' => 'call me', 'timezone' => 'Mars/Olympus',
            'avatar' => UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;'),
        ])->assertRedirect(route('admin.account.settings'))
            ->assertSessionHasErrors(['name', 'email', 'phone', 'timezone', 'avatar']);

        $this->put(route('admin.account.profile.update'), ['name' => 'Me', 'email' => 'new@burok.test'])->assertSessionHasErrors('current_password');
        $this->put(route('admin.account.profile.update'), ['name' => 'Me', 'email' => 'new@burok.test', 'current_password' => 'wrong-password'])->assertSessionHasErrors('current_password');
        $this->assertSame('me@burok.test', $admin->refresh()->email);

        $this->put(route('admin.account.profile.update'), ['name' => 'Me', 'email' => 'New@Burok.test', 'current_password' => self::PASSWORD])->assertSessionHasNoErrors();
        $this->assertSame('new@burok.test', $admin->refresh()->email);
    }

    public function test_changing_the_password(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'admin');

        $this->put(route('admin.account.password.update'), ['current_password' => 'wrong-password', 'password' => 'NewSecret2026x', 'password_confirmation' => 'NewSecret2026x'])
            ->assertSessionHasErrorsIn('password', 'current_password');
        $this->put(route('admin.account.password.update'), ['current_password' => self::PASSWORD, 'password' => 'short1', 'password_confirmation' => 'short1'])
            ->assertSessionHasErrorsIn('password', 'password');
        $this->put(route('admin.account.password.update'), ['current_password' => self::PASSWORD, 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD])
            ->assertSessionHasErrorsIn('password', 'password');
        $this->assertTrue(Hash::check(self::PASSWORD, $admin->refresh()->password));

        $this->put(route('admin.account.password.update'), ['current_password' => self::PASSWORD, 'password' => 'NewSecret2026x', 'password_confirmation' => 'NewSecret2026x'])
            ->assertRedirect(route('admin.account.settings').'#security')->assertSessionHasNoErrors();

        $admin->refresh();
        $this->assertTrue(Hash::check('NewSecret2026x', $admin->password));
        $this->assertNotNull($admin->password_changed_at);
        $this->get(route('admin.profile.show'))->assertOk(); // this browser stays signed in
    }

    public function test_signing_out_other_browsers_needs_the_current_password(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'admin');
        $before = $admin->password;

        $this->post(route('admin.account.sessions.logout'), ['current_password' => 'wrong-password'])->assertSessionHasErrorsIn('sessions', 'current_password');
        $this->assertSame($before, $admin->refresh()->password);

        $this->post(route('admin.account.sessions.logout'), ['current_password' => self::PASSWORD])
            ->assertRedirect(route('admin.account.settings').'#security')->assertSessionHasNoErrors();
        $admin->refresh();
        $this->assertNotSame($before, $admin->password); // re-hashed: other sessions no longer match
        $this->assertTrue(Hash::check(self::PASSWORD, $admin->password));
    }

    public function test_guests_customers_and_linguists_cannot_reach_admin_profile_pages(): void
    {
        $routes = [
            ['get', route('admin.profile.show')],
            ['get', route('admin.account.settings')],
            ['put', route('admin.account.profile.update')],
            ['put', route('admin.account.password.update')],
            ['post', route('admin.account.sessions.logout')],
        ];

        foreach ([null, User::factory()->create(), Linguist::factory()->create()] as $who) {
            if ($who !== null) {
                $this->actingAs($who, $who instanceof User ? 'web' : 'linguist');
            }

            foreach ($routes as [$method, $url]) {
                $this->{$method}($url, ['name' => 'Hacker', 'email' => 'x@x.test'])->assertRedirect(route('admin.login'));
            }
        }

        $this->assertSame(0, Admin::query()->where('name', 'Hacker')->count());
    }
}
