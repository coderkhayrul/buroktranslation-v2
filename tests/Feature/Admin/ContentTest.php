<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\CmsPageType;
use App\Enums\ContentStatus;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\CmsPage;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\Media;
use App\Models\Role;
use App\Services\Content\HtmlSanitizer;
use App\Services\Seo\SchemaService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ContentTest extends AdminTestCase
{
    private function image(): Media
    {
        $media = new Media(['alt' => 'Team photo']);
        $media->forceFill(['disk' => 'public', 'path' => 'media/x/'.uniqid().'.png', 'original_name' => 'team.png', 'mime_type' => 'image/png', 'extension' => 'png', 'size' => 100])->save();

        return $media;
    }

    public function test_content_pages_need_content_manage(): void
    {
        $this->actingAs($this->admin(Role::SUPPORT_REVIEWER), 'admin');

        foreach (['/admin/media', '/admin/pages', '/admin/blog', '/admin/faqs', '/admin/seo', '/admin/blog-categories', '/admin/faq-categories'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_media_upload_uses_random_names_and_rejects_unsafe_files(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin(Role::MANAGER), 'admin');

        $this->post('/admin/media', ['files' => [UploadedFile::fake()->image('My Photo.jpg', 800, 600)], 'alt' => 'Translator at work'])
            ->assertRedirect('/admin/media')->assertSessionHasNoErrors();

        $media = Media::query()->sole();
        $this->assertSame('My Photo.jpg', $media->original_name);
        $this->assertStringNotContainsString('Photo', $media->path);
        $this->assertStringStartsWith('media/', $media->path);
        $this->assertSame([800, 600], [$media->width, $media->height]);
        $this->assertSame('Translator at work', $media->alt);
        Storage::disk('public')->assertExists($media->path);

        $bad = [
            UploadedFile::fake()->create('shell.php', 1, 'application/x-php'),
            UploadedFile::fake()->createWithContent('logo.svg', '<svg onload="alert(1)"/>'),
            UploadedFile::fake()->image('huge.jpg')->size(6000),
        ];
        foreach ($bad as $file) {
            $this->post('/admin/media', ['files' => [$file]])->assertSessionHasErrors('files.0');
        }
        $this->assertSame(1, Media::query()->count());

        $this->getJson('/admin/media')->assertOk()->assertJsonPath('data.0.alt', 'Translator at work')->assertJsonPath('data.0.is_image', true);

        $this->put("/admin/media/{$media->id}", ['alt' => 'New alt', 'title' => 'Hero'])->assertRedirect();
        $this->assertSame('New alt', $media->fresh()->alt);
        $this->get("/admin/media/{$media->id}/edit")->assertOk()->assertSee('New alt');

        $page = CmsPage::query()->create(['type' => 'page', 'title' => 'About', 'slug' => 'about', 'featured_media_id' => $media->id]);
        $this->delete("/admin/media/{$media->id}")->assertRedirect('/admin/media');
        $this->assertModelMissing($media);
        Storage::disk('public')->assertMissing($media->path);
        $this->assertNull($page->fresh()->featured_media_id);
        $this->assertDatabaseHas('activity_logs', ['event' => 'media.deleted']);
    }

    public function test_pages_crud_with_seo_and_sanitized_body(): void
    {
        $this->actingAs($this->admin(Role::MANAGER), 'admin');
        $og = $this->image();

        $this->post('/admin/pages', [
            'type' => 'use_case', 'title' => 'Immigration Translation', 'slug' => '', 'status' => 'published',
            'body' => '<h2 onclick="x()">Hi</h2><script>alert(1)</script><p><a href="javascript:alert(1)">bad</a> <a href="/order" target="_blank">ok</a></p>',
            'meta_title' => 'USCIS translations', 'meta_description' => 'Certified.', 'canonical_url' => 'https://example.com/use-cases/immigration-translation',
            'og_title' => 'OG', 'og_description' => 'OG desc', 'og_image_id' => $og->id, 'noindex' => '1',
        ])->assertRedirect();

        $page = CmsPage::query()->sole();
        $this->assertSame(CmsPageType::UseCase, $page->type);
        $this->assertSame('immigration-translation', $page->slug);
        $this->assertSame('/use-cases/immigration-translation', $page->type->path($page->slug));
        $this->assertNotNull($page->published_at);
        $this->assertTrue($page->noindex);
        $this->assertStringNotContainsString('script', $page->body);
        $this->assertStringNotContainsString('onclick', $page->body);
        $this->assertStringNotContainsString('javascript:', $page->body);
        $this->assertStringContainsString('rel="noopener noreferrer"', $page->body);
        $this->assertSame('USCIS translations', $page->seoMeta()['title']);
        $this->assertSame('noindex, follow', $page->seoMeta()['robots']);

        // Same slug is fine for another type, not the same type.
        $this->post('/admin/pages', ['type' => 'use_case', 'title' => 'Immigration translation', 'status' => 'draft'])->assertSessionHasErrors('slug');
        $this->post('/admin/pages', ['type' => 'industry', 'title' => 'Immigration translation', 'status' => 'draft'])->assertSessionHasNoErrors();
        $this->post('/admin/pages', ['type' => 'page', 'title' => 'X', 'status' => 'live', 'canonical_url' => 'javascript:alert(1)', 'og_image_id' => 999])
            ->assertSessionHasErrors(['status', 'canonical_url', 'og_image_id']);

        $this->get('/admin/pages?type=use_case')->assertOk()->assertSee('Immigration Translation');
        $this->get("/admin/pages/{$page->id}/edit")->assertOk()->assertSee('USCIS translations');

        $this->put("/admin/pages/{$page->id}", ['type' => 'use_case', 'title' => 'Immigration', 'slug' => 'immigration', 'status' => 'draft'])->assertRedirect();
        $this->assertSame(ContentStatus::Draft, $page->fresh()->status);
        $this->assertFalse($page->fresh()->noindex);

        $this->delete("/admin/pages/{$page->id}")->assertRedirect('/admin/pages?type=use_case');
        $this->assertModelMissing($page);
        foreach (['cms_page.created', 'cms_page.updated', 'cms_page.deleted'] as $event) {
            $this->assertDatabaseHas('activity_logs', ['event' => $event]);
        }
    }

    public function test_blog_categories_posts_and_article_schema(): void
    {
        $admin = $this->admin(Role::MANAGER, ['name' => 'Ana Writer']);
        $this->actingAs($admin, 'admin');

        $this->post('/admin/blog-categories', ['name' => 'USCIS Tips', 'description' => 'Guides'])->assertRedirect('/admin/blog-categories');
        $category = BlogCategory::query()->sole();
        $this->assertSame('uscis-tips', $category->slug);
        $this->post('/admin/blog-categories', ['name' => 'USCIS Tips'])->assertSessionHasErrors(['name', 'slug']);

        $this->post('/admin/blog', [
            'title' => 'How to translate a birth certificate', 'blog_category_id' => $category->id, 'status' => 'published',
            'excerpt' => 'A short guide.', 'body' => '<p>Step one <img src="x.png" onerror="alert(1)" alt="x"></p><iframe src="https://evil"></iframe>',
        ])->assertRedirect();

        $post = BlogPost::query()->sole();
        $this->assertSame('how-to-translate-a-birth-certificate', $post->slug);
        $this->assertSame($admin->id, $post->author_admin_id);
        $this->assertStringNotContainsString('onerror', $post->body);
        $this->assertStringNotContainsString('iframe', $post->body);
        $this->assertTrue($post->isPublished());

        $schema = app(SchemaService::class)->article($post);
        $this->assertSame('Article', $schema['@type']);
        $this->assertSame('How to translate a birth certificate', $schema['headline']);
        $this->assertSame('Ana Writer', $schema['author']['name']);
        $this->assertSame('USCIS Tips', $schema['articleSection']);
        $this->assertSame($post->url(), $schema['mainEntityOfPage']['@id']);
        $this->assertStringNotContainsString('</script>', SchemaService::encode(['x' => '</script><script>alert(1)</script>']));

        $this->get("/admin/blog/{$post->id}/edit")->assertOk()->assertSee('&quot;@type&quot;: &quot;Article&quot;', false);
        $this->get('/admin/blog?status=draft')->assertOk()->assertDontSee('How to translate');
        $this->get("/admin/blog?category={$category->id}")->assertOk()->assertSee('How to translate');

        $this->delete("/admin/blog-categories/{$category->id}")->assertRedirect();
        $this->assertNull($post->fresh()->blog_category_id);

        $this->delete("/admin/blog/{$post->id}")->assertRedirect('/admin/blog');
        $this->assertModelMissing($post);
    }

    public function test_faqs_with_categories_homepage_flag_and_faq_schema(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->post('/admin/faq-categories', ['name' => 'Pricing', 'sort_order' => 1])->assertRedirect();
        $category = FaqCategory::query()->sole();

        $this->post('/admin/faqs', ['question' => 'How much?', 'answer' => '<p>From <strong>$24.95</strong> a page.</p><h2>x</h2><img src="a.png">', 'faq_category_id' => $category->id, 'is_published' => '1', 'show_on_homepage' => '1'])->assertRedirect('/admin/faqs');
        $this->post('/admin/faqs', ['question' => 'Hidden one?', 'answer' => 'Nope', 'is_published' => '0', 'show_on_homepage' => '1'])->assertRedirect();
        $this->post('/admin/faqs', ['question' => '', 'answer' => '', 'faq_category_id' => 999])->assertSessionHasErrors(['question', 'answer', 'faq_category_id']);

        $faq = Faq::query()->where('question', 'How much?')->sole();
        $this->assertSame('<p>From <strong>$24.95</strong> a page.</p>x', $faq->answer);

        $this->get('/admin/faqs?status=homepage')->assertOk()->assertSee('How much?')->assertDontSee('Hidden one?')
            ->assertSee('&quot;@type&quot;: &quot;FAQPage&quot;', false);

        $schema = app(SchemaService::class)->faqPage(Faq::query()->homepage()->get());
        $this->assertSame('FAQPage', $schema['@type']);
        $this->assertCount(1, $schema['mainEntity']);
        $this->assertSame('How much?', $schema['mainEntity'][0]['name']);
        $this->assertSame('Answer', $schema['mainEntity'][0]['acceptedAnswer']['@type']);

        $this->put("/admin/faqs/{$faq->id}", ['question' => 'How much is it?', 'answer' => 'Cheap', 'show_on_homepage' => '0', 'is_published' => '1'])->assertRedirect();
        $this->assertFalse($faq->fresh()->show_on_homepage);

        $this->delete("/admin/faq-categories/{$category->id}")->assertRedirect();
        $this->assertNull($faq->fresh()->faq_category_id);
        $this->delete("/admin/faqs/{$faq->id}")->assertRedirect();
        $this->assertModelMissing($faq);
    }

    public function test_content_screens_render(): void
    {
        $this->actingAs($this->admin(Role::MANAGER), 'admin');
        $this->image();

        foreach (['/admin/media', '/admin/pages/create?type=industry', '/admin/blog/create', '/admin/blog-categories', '/admin/faqs/create', '/admin/faq-categories', '/admin/seo', '/admin'] as $url) {
            $this->get($url)->assertOk()->assertSee('Media library');
        }
    }

    public function test_sanitizer_allow_list(): void
    {
        $s = new HtmlSanitizer;

        $this->assertSame('<p>hi</p>', $s->clean('<p style="color:red" onmouseover="x">hi</p>'));
        $this->assertSame('<a>x</a>', $s->clean('<a href="JaVaScRiPt:alert(1)">x</a>'));
        $this->assertSame('<a>x</a>', $s->clean('<a href="//evil.com">x</a>'));
        $this->assertSame('<a href="mailto:a@b.co">x</a>', $s->clean('<a href="mailto:a@b.co">x</a>'));
        $this->assertSame('<img alt="a">', $s->clean('<img src="data:image/png;base64,xx" alt="a">'));
        $this->assertSame('text', $s->clean('<custom-tag>text</custom-tag><style>p{}</style><!-- c -->'));
        $this->assertSame('', $s->clean(null));
    }

    public function test_sitemap_and_robots_are_route_backed_and_admin_controlled(): void
    {
        CmsPage::query()->create(['type' => 'page', 'title' => 'About', 'slug' => 'about', 'status' => 'published', 'published_at' => now()->subDay()]);
        CmsPage::query()->create(['type' => 'industry', 'title' => 'Legal', 'slug' => 'legal', 'status' => 'published']);
        CmsPage::query()->create(['type' => 'page', 'title' => 'Draft', 'slug' => 'draft-page', 'status' => 'draft']);
        CmsPage::query()->create(['type' => 'page', 'title' => 'Hidden', 'slug' => 'hidden-page', 'status' => 'published', 'noindex' => true]);
        CmsPage::query()->create(['type' => 'page', 'title' => 'Dupe', 'slug' => 'dupe', 'status' => 'published', 'canonical_url' => 'https://other.example/x']);
        CmsPage::query()->create(['type' => 'page', 'title' => 'Later', 'slug' => 'later', 'status' => 'published', 'published_at' => now()->addWeek()]);
        BlogPost::query()->create(['title' => 'Post', 'slug' => 'a-post', 'status' => 'published', 'published_at' => now()->subHour()]);

        $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();
        $this->assertStringStartsWith('<?xml version="1.0" encoding="UTF-8"?>', $xml);
        $this->assertNotFalse(simplexml_load_string($xml));
        foreach (['/about', '/industries', '/blog/a-post', '/order'] as $path) {
            $this->assertStringContainsString('<loc>'.url($path).'</loc>', $xml);
        }
        // Use cases and industries are sections of their listing pages; CMS pages only tune the fixed pages.
        foreach (['draft-page', 'hidden-page', '/dupe', '/later', '/industries/legal'] as $path) {
            $this->assertStringNotContainsString($path, $xml);
        }

        $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Disallow: /admin')->assertSee('Sitemap: '.url('/sitemap.xml'));

        $this->actingAs($this->admin(Role::MANAGER), 'admin');
        $this->get('/admin/seo')->assertOk()->assertSee(url('/about'));
        $this->put('/admin/seo', ['robots_txt' => "User-agent: *\nDisallow: /private\n<script>"])->assertSessionHasErrors('robots_txt');
        $this->put('/admin/seo', ['robots_txt' => "# custom\nUser-agent: *\nDisallow: /private"])->assertRedirect('/admin/seo');

        $body = $this->get('/robots.txt')->getContent();
        $this->assertStringContainsString('Disallow: /private', $body);
        $this->assertStringNotContainsString('Disallow: /admin', $body);
        $this->assertStringContainsString('Sitemap: '.url('/sitemap.xml'), $body);

        // Saving content rebuilds the cached sitemap.
        $this->post('/admin/pages', ['type' => 'page', 'title' => 'Contact', 'status' => 'published'])->assertRedirect();
        $this->assertStringContainsString(url('/contact'), $this->get('/sitemap.xml')->getContent());
    }
}
