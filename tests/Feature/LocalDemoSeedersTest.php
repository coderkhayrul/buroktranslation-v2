<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\CmsPage;
use Database\Seeders\LocalDemoBlogsSeeder;
use Database\Seeders\LocalDemoPagesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalDemoSeedersTest extends TestCase
{
    use RefreshDatabase;

    private const SEEDERS = [LocalDemoBlogsSeeder::class, LocalDemoPagesSeeder::class];

    public function test_demo_content_is_idempotent_and_renders(): void
    {
        $this->seed(self::SEEDERS);
        $this->seed(self::SEEDERS);

        $this->assertSame([4, 3, 4], [BlogPost::query()->count(), BlogCategory::query()->count(), CmsPage::query()->count()]);

        $index = $this->get('/blog')->assertOk();

        foreach (BlogPost::query()->get() as $post) {
            $index->assertSee($post->title);
            $this->get('/blog/'.$post->slug)->assertOk()->assertSee($post->title)->assertSee($post->meta_description);
        }

        $this->get('/about')->assertOk()->assertSee('Meet Burok Translation: native-speaking linguists');
        $this->get('/privacy-policy')->assertOk()->assertSee('Changes and questions');
        $this->get('/refund-policy')->assertOk()->assertSee('This policy covers every order placed on this website.');
        $this->get('/terms')->assertOk()->assertSee('These terms apply when you use this website or order a translation.');
    }

    public function test_pages_saved_by_an_admin_are_not_overwritten(): void
    {
        $this->seed(LocalDemoPagesSeeder::class);
        $page = CmsPage::query()->where('slug', 'privacy-policy')->sole();
        $page->forceFill(['title' => 'Our own policy', 'updated_by_admin_id' => Admin::factory()->create()->id])->save();

        $this->seed(LocalDemoPagesSeeder::class);

        $this->assertSame('Our own policy', $page->refresh()->title);
    }

    public function test_nothing_is_seeded_outside_local_and_testing(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        foreach (self::SEEDERS as $seeder) {
            $this->app->call([$this->app->make($seeder), 'run']);
        }

        $this->assertSame(0, BlogPost::query()->count() + BlogCategory::query()->count() + CmsPage::query()->count());
    }
}
