<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\OrderPurpose;
use App\Enums\OrderStatus;
use App\Models\Admin;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\CmsPage;
use App\Models\ContactMessage;
use App\Models\Faq;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\Review;
use App\Services\Settings\SettingService;
use Database\Seeders\DocumentTypeSeeder;
use Database\Seeders\FaqSeeder;
use Database\Seeders\HomepageContentSeeder;
use Database\Seeders\LanguageSeeder;
use Database\Seeders\SolutionsContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class FrontendPagesTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = [
        '/certified', '/standard', '/languages', '/documents', '/use-cases', '/industries', '/pricing', '/about',
        '/reviews', '/blog', '/faq', '/contact', '/privacy-policy', '/refund-policy', '/terms', '/sitemap', '/translator',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([LanguageSeeder::class, DocumentTypeSeeder::class, HomepageContentSeeder::class, FaqSeeder::class, SolutionsContentSeeder::class]);
    }

    /** JSON-LD blocks on a page, decoded. @return list<array<string, mixed>> */
    private function schemas(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);

        return array_map(fn (string $json): array => json_decode($json, true, flags: JSON_THROW_ON_ERROR), $m[1]);
    }

    /** @return list<string> the @type of every schema, @graph items included */
    private function types(string $html): array
    {
        $types = [];

        foreach ($this->schemas($html) as $schema) {
            foreach ($schema['@graph'] ?? [$schema] as $item) {
                $types[] = $item['@type'];
            }
        }

        return $types;
    }

    private function review(array $attributes = []): Review
    {
        $order = Order::factory()->create(['status' => OrderStatus::Delivered, 'purpose' => OrderPurpose::Immigration]);
        $review = new Review(['rating' => 5, 'title' => 'Accepted first time', 'body' => 'USCIS accepted it with no questions.', 'author_location' => 'Houston, US']);
        $review->forceFill(['order_id' => $order->id, 'author_name' => 'Sofia R.', 'status' => 'approved', 'is_featured' => false, ...$attributes])->save();

        return $review;
    }

    public function test_every_inner_page_renders_with_its_own_seo_and_breadcrumbs(): void
    {
        foreach (self::PAGES as $path) {
            $html = $this->get($path)->assertOk()->getContent();

            $this->assertSame(1, substr_count($html, '<title>'), $path);
            $this->assertStringContainsString('<link rel="canonical" href="'.url($path).'">', $html, $path);
            $this->assertStringContainsString('<meta property="og:url" content="'.url($path).'">', $html, $path);
            $this->assertContains('BreadcrumbList', $this->types($html), $path);
            $this->assertContains('Organization', $this->types($html), $path);
            $this->assertStringNotContainsString('.html"', $html, $path);
        }

        $this->get('/pricing')->assertSee('<title>Pricing | Burok Translation</title>', false);
        $this->get('/certified')->assertSee('Certified translation from $22 per page', false);
    }

    public function test_cms_page_overrides_fixed_page_seo_and_policy_text(): void
    {
        $page = CmsPage::query()->create([
            'type' => 'page', 'slug' => 'privacy-policy', 'title' => 'Privacy', 'status' => 'published', 'published_at' => now()->subDay(),
            'meta_title' => 'Our privacy promise', 'meta_description' => 'How we protect your files.', 'noindex' => true,
            'excerpt' => 'Short lead from the CMS.',
            'body' => '<p>Intro text.</p><h2>What we keep</h2><p>Only your order.</p><h2>Deleting data</h2><p>Ask us any time.</p>',
        ]);

        $this->get('/privacy-policy')->assertOk()
            ->assertSee('<title>Our privacy promise</title>', false)
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee('Short lead from the CMS.')
            ->assertSee('<section class="legal-sec" id="what-we-keep">', false)
            ->assertSee('<span class="sec-num">2.</span>Deleting data', false)
            ->assertDontSee('Who we are');

        // Noindexed in the CMS -> dropped from sitemap.xml; other fixed pages stay.
        $xml = $this->get('/sitemap.xml')->getContent();
        $this->assertStringNotContainsString('<loc>'.url('/privacy-policy').'</loc>', $xml);
        $this->assertStringContainsString('<loc>'.url('/refund-policy').'</loc>', $xml);

        $page->delete();
        $this->get('/privacy-policy')->assertSee('Who we are');
    }

    public function test_terms_page_has_built_in_text_and_is_linked(): void
    {
        $this->get('/terms')->assertOk()
            ->assertSee('<title>Terms of Service | Burok Translation</title>', false)
            ->assertSee('Placing an order');

        foreach (['/', '/order', '/refund-policy', '/privacy-policy', '/sitemap'] as $path) {
            $this->get($path)->assertSee('href="'.url('/terms').'"', false);
        }

        $this->assertStringContainsString('<loc>'.url('/terms').'</loc>', $this->get('/sitemap.xml')->getContent());
    }

    public function test_prices_come_from_settings(): void
    {
        app(SettingService::class)->update('pricing', ['certified_page_rate' => '24.95', 'standard_word_rate' => '0.10', 'standard_minimum' => '30.00', 'apostille_fee' => '95.00', 'rush_surcharge_percent' => 60], Admin::factory()->create());

        $this->get('/certified')->assertOk()->assertSee('<strong>$24.95</strong><span>per page</span>', false)->assertDontSee('$22');
        $this->get('/standard')->assertOk()->assertSee('$0.10')->assertSee('$30 minimum order');
        $pricing = $this->get('/pricing')->assertOk()->assertSee('Rush +60%')->assertSee('$95')->getContent();
        $this->assertStringContainsString('"page":24.95', $pricing);
        $this->assertStringContainsString('"minStandard":30', $pricing);

        $offers = collect($this->schemas($pricing))->where('@type', 'Service')->pluck('offers.price')->all();
        $this->assertSame(['24.95', '0.10'], $offers);
    }

    public function test_solution_directories_are_database_driven(): void
    {
        $languages = $this->get('/languages')->assertOk();
        $languages->assertSee('data-region="europe" data-letter="S" data-search="spanish español"', false)
            ->assertSee('<button type="button" class="rv-filter" data-region="southasia">South Asia</button>', false)
            ->assertSee(e(route('order', ['from' => 'Bengali'])), false);

        $this->get('/documents')->assertOk()
            ->assertSee('<button type="button" class="rv-filter" data-cat="civil">', false)
            ->assertSee('<strong>Birth certificate</strong>', false)
            ->assertSee('1 to 2 pages');

        $useCases = $this->get('/use-cases')->assertOk();
        $useCases->assertSee('<article class="use-card" id="green-card" data-ucat="immigration"', false)
            ->assertSee('<button type="button" class="rv-filter" data-ucat="work">Work and business</button>', false)
            ->assertSee(e(route('order', ['service' => 'certified', 'purpose' => 'immigration'])), false);
        $this->assertContains('ItemList', $this->types($useCases->getContent()));

        $this->get('/industries')->assertOk()
            ->assertSee('id="tab-legal"', false)
            ->assertSee('<strong>60%</strong><span>faster turnaround for litigation teams</span>', false)
            ->assertSee('<strong>NDA before upload</strong><small>Matter-level confidentiality for every file.</small>', false)
            ->assertSee('Talk to our legal team');

        // Drafts stay off the listings; the CMS detail URLs open the card / tab.
        CmsPage::query()->where('slug', 'visa')->update(['status' => 'draft']);
        $this->get('/use-cases')->assertDontSee('id="visa"', false);
        $this->get('/use-cases/green-card')->assertRedirect(url('/use-cases').'#green-card')->assertStatus(301);
        $this->get('/industries/legal')->assertRedirect(url('/industries').'#legal');
    }

    public function test_faq_page_groups_published_questions(): void
    {
        Faq::query()->create(['question' => 'Draft question?', 'answer' => 'No', 'is_published' => false]);

        $response = $this->get('/faq')->assertOk()
            ->assertSee('<section class="faq-group" id="cat-ordering" data-cat="ordering">', false)
            ->assertSee('id="q-how-do-i-place-an-order"', false)
            ->assertSee('<a href="/order">Start your order</a>', false)
            ->assertDontSee('Draft question?');

        $faqPage = collect($this->schemas($response->getContent()))->firstWhere('@type', 'FAQPage');
        $this->assertCount(Faq::query()->published()->count(), $faqPage['mainEntity']);

        // Service pages show their FAQ topic.
        $this->get('/certified')->assertSee("What's the difference between certified and notarized?");
    }

    public function test_reviews_page_shows_published_reviews_and_rating(): void
    {
        $this->review(['is_featured' => true, 'body' => 'Featured quote text.']);
        $this->review(['rating' => 4, 'author_name' => 'Arif H.']);
        $this->review(['status' => 'hidden', 'body' => 'Hidden review body']);

        $html = $this->get('/reviews')->assertOk()
            ->assertSee('<strong>4.5</strong>', false)
            ->assertSee('2 reviews')
            ->assertSee('<blockquote>Featured quote text.</blockquote>', false)
            ->assertSee('data-cat="immigration" data-rating="4"', false)
            ->assertSee('<span class="rv-initials" aria-hidden="true">AH</span>', false)
            ->assertSee('--w:50%', false)
            ->assertSee(route('account.orders.index'))
            ->assertDontSee('Hidden review body')
            ->assertDontSee('id="writeReview"', false)
            ->getContent();

        $organization = collect($this->schemas($html))->first(fn (array $s): bool => isset($s['aggregateRating']));
        $this->assertSame(['@type' => 'AggregateRating', 'ratingValue' => 4.5, 'reviewCount' => 2, 'bestRating' => 5, 'worstRating' => 1], $organization['aggregateRating']);
    }

    public function test_blog_listing_and_article(): void
    {
        $category = BlogCategory::query()->create(['name' => 'Immigration', 'slug' => 'immigration']);
        $older = BlogPost::query()->create(['blog_category_id' => $category->id, 'title' => 'Older guide', 'slug' => 'older-guide', 'excerpt' => 'Old', 'body' => '<p>Old body</p>', 'status' => 'published', 'published_at' => now()->subDays(3)]);
        $post = BlogPost::query()->create([
            'blog_category_id' => $category->id, 'title' => 'USCIS checklist', 'slug' => 'uscis-checklist', 'excerpt' => 'What USCIS asks for.',
            'body' => '<p class="lead-para">Intro</p><h2>What USCIS requires</h2><p>Two things.</p><h2 id="custom">Checklist</h2>',
            'status' => 'published', 'published_at' => now()->subDay(), 'meta_title' => 'USCIS translation checklist',
        ]);
        BlogPost::query()->create(['title' => 'Draft post', 'slug' => 'draft-post', 'status' => 'draft']);

        $this->get('/blog')->assertOk()
            ->assertSee('<span class="fp-badge"><i class="fa-solid fa-star"></i>Editor\'s pick</span>', false)
            ->assertSee('<h2><a href="'.$post->url().'">USCIS checklist</a></h2>', false)
            ->assertSee('<article class="post-card" data-cat="immigration">', false)
            ->assertSee('<button type="button" class="rv-filter" data-filter="immigration">Immigration</button>', false)
            ->assertSee('action="'.route('newsletter.store').'"', false)
            ->assertDontSee('Draft post');

        $html = $this->get('/blog/uscis-checklist')->assertOk()
            ->assertSee('<title>USCIS translation checklist | Burok Translation</title>', false)
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertSee('<h2 id="what-uscis-requires">What USCIS requires</h2>', false)
            ->assertSee('<h2 id="custom">Checklist</h2>', false)
            ->assertSee('<p class="lead-para">Intro</p>', false)
            ->assertSee('<strong>Older guide</strong>', false)
            ->assertDontSee('id="commentForm"', false)
            ->getContent();
        $this->assertContains('Article', $this->types($html));

        $this->get('/blog/draft-post')->assertNotFound();
        $this->get('/blog/'.$older->slug)->assertOk()->assertSee('<strong>USCIS checklist</strong>', false);

        // The blog newsletter form subscribes with its own source.
        $this->postJson('/newsletter', ['email' => 'reader@example.com', 'source' => 'blog'])->assertOk();
        $this->assertSame('blog', NewsletterSubscriber::query()->where('email', 'reader@example.com')->value('source'));
    }

    public function test_contact_form_posts_a_message(): void
    {
        $this->get('/contact')->assertOk()
            ->assertSee('<form id="msgForm" method="POST" action="'.route('contact.store').'" novalidate>', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="website"', false)
            ->assertDontSee('id="cFile"', false);

        $this->postJson('/contact', ['topic' => 'order', 'name' => 'Amira N.', 'email' => 'amira@example.com', 'message' => 'Where is my translation?'])
            ->assertStatus(422)->assertJsonValidationErrors('order_number');

        $this->postJson('/contact', ['topic' => 'order', 'order_number' => 'BT-123456', 'name' => 'Amira N.', 'email' => 'Amira@Example.com', 'message' => 'Where is my translation?'])
            ->assertCreated();
        $this->postJson('/contact', ['topic' => 'business', 'company' => 'Acme Law', 'name' => 'Dan K.', 'email' => 'dan@example.com', 'message' => 'We need a monthly invoice.'])
            ->assertCreated();

        $order = ContactMessage::query()->where('email', 'amira@example.com')->firstOrFail();
        $this->assertSame('Question about an order BT-123456', $order->subject);
        $business = ContactMessage::query()->where('email', 'dan@example.com')->firstOrFail();
        $this->assertSame('Business account', $business->subject);
        $this->assertStringStartsWith("Company: Acme Law\n\n", $business->message);

        RateLimiter::clear('contact');
    }

    public function test_html_sitemap_and_xml_sitemap_list_the_pages(): void
    {
        BlogPost::query()->create(['title' => 'Newest guide', 'slug' => 'newest-guide', 'status' => 'published', 'published_at' => now()->subHour()]);

        $this->get('/sitemap')->assertOk()
            ->assertSee('<a href="'.url('/use-cases').'#green-card">Green card and USCIS</a>', false)
            ->assertSee('<a href="'.url('/industries').'#legal">Legal</a>', false)
            ->assertSee('<a href="'.url('/faq').'#cat-pricing">Pricing and payment</a>', false)
            ->assertSee('<strong>Newest guide</strong><small>Our newest guide</small>', false)
            ->assertSee('Specialist translation for 8 industries');

        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
        foreach (['/certified', '/languages', '/use-cases', '/reviews', '/blog', '/faq', '/contact', '/blog/newest-guide'] as $path) {
            $this->assertStringContainsString('<loc>'.url($path).'</loc>', $xml, $path);
        }
        $this->assertStringNotContainsString('/use-cases/green-card', $xml);
    }

    public function test_content_seeders_are_idempotent(): void
    {
        $faqs = Faq::query()->count();
        $pages = CmsPage::query()->count();

        $this->seed([FaqSeeder::class, SolutionsContentSeeder::class]);

        $this->assertSame($faqs, Faq::query()->count());
        $this->assertSame($pages, CmsPage::query()->count());
        // Homepage use cases that share a slug with a design card got a topic, not a duplicate.
        $this->assertSame('Work and business', CmsPage::query()->where('type', 'use_case')->where('slug', 'business')->value('category'));
    }
}
