<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\DocumentCategory;
use App\Enums\ServiceType;
use App\Models\DocumentType;
use App\Models\Language;
use App\Models\Role;
use Database\Seeders\DocumentTypeSeeder;
use Database\Seeders\LanguageSeeder;

class CatalogTest extends AdminTestCase
{
    public function test_seeders_load_the_design_catalogue(): void
    {
        $this->seed([LanguageSeeder::class, DocumentTypeSeeder::class]);

        $this->assertSame(80, Language::query()->count());
        $this->assertSame(22, Language::query()->where('is_popular', true)->count());
        $this->assertSame('العربية', Language::query()->where('code', 'ar')->value('name_native'));
        $this->assertSame(35, DocumentType::query()->count());
        $this->assertSame(DocumentCategory::Identity, DocumentType::query()->where('slug', 'passport')->sole()->category);
    }

    public function test_language_crud(): void
    {
        $this->actingAs($this->admin(Role::MANAGER), 'admin');

        $this->post('/admin/languages', ['name_en' => 'Spanish', 'name_native' => 'Español', 'code' => 'es', 'is_popular' => '1', 'is_active' => '1', 'sort_order' => '5'])
            ->assertRedirect('/admin/languages');
        $spanish = Language::query()->where('code', 'es')->sole();
        $this->assertTrue($spanish->is_popular);

        $this->get('/admin/languages?q=espa')->assertOk()->assertSee('Español');
        $this->get('/admin/languages?status=inactive')->assertOk()->assertDontSee('Español');

        $this->put("/admin/languages/{$spanish->id}", ['name_en' => 'Spanish', 'name_native' => 'Español', 'code' => 'es', 'is_active' => '0'])->assertRedirect();
        $this->assertFalse($spanish->fresh()->is_active);

        $this->delete("/admin/languages/{$spanish->id}")->assertRedirect();
        $this->assertModelMissing($spanish);

        foreach (['language.created', 'language.updated', 'language.deleted'] as $event) {
            $this->assertDatabaseHas('activity_logs', ['event' => $event]);
        }
    }

    public function test_language_validation(): void
    {
        Language::query()->create(['name_en' => 'French', 'name_native' => 'Français', 'code' => 'fr']);
        $this->actingAs($this->admin(), 'admin');

        $this->post('/admin/languages', ['name_en' => 'French', 'name_native' => 'x', 'code' => 'fr'])->assertSessionHasErrors(['name_en', 'code']);
        $this->post('/admin/languages', ['name_en' => 'Klingon', 'name_native' => 'x', 'code' => 'Klingon!'])->assertSessionHasErrors('code');

        foreach (['pt-BR', 'zh-Hans', 'es-419', 'prs'] as $code) {
            $this->post('/admin/languages', ['name_en' => 'L '.$code, 'name_native' => 'x', 'code' => $code])->assertSessionHasNoErrors();
        }
    }

    public function test_document_type_crud_and_slug(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->post('/admin/document-types', [
            'name' => 'Birth Certificate', 'slug' => '', 'category' => 'civil', 'icon' => 'fa-baby',
            'description' => 'USCIS', 'default_service_type' => 'certified', 'is_active' => '1', 'is_featured' => '1',
        ])->assertRedirect('/admin/document-types');

        $type = DocumentType::query()->sole();
        $this->assertSame('birth-certificate', $type->slug);
        $this->assertSame(ServiceType::Certified, $type->default_service_type);

        $this->post('/admin/document-types', ['name' => 'Birth certificate', 'category' => 'civil', 'icon' => 'fa-baby', 'default_service_type' => 'certified'])
            ->assertSessionHasErrors('slug');
        $this->post('/admin/document-types', ['name' => 'X', 'category' => 'space', 'icon' => '<script>', 'default_service_type' => 'rush'])
            ->assertSessionHasErrors(['category', 'icon', 'default_service_type']);

        $this->get('/admin/document-types?category=civil')->assertOk()->assertSee('Birth Certificate');
        $this->get('/admin/document-types?category=legal')->assertOk()->assertDontSee('Birth Certificate');

        $this->put("/admin/document-types/{$type->id}", ['name' => 'Birth certificate', 'slug' => 'birth-certificate', 'category' => 'civil', 'icon' => 'fa-baby', 'default_service_type' => 'standard'])
            ->assertSessionHasNoErrors();
        $this->assertSame(ServiceType::Standard, $type->fresh()->default_service_type);

        $this->delete("/admin/document-types/{$type->id}")->assertRedirect();
        $this->assertModelMissing($type);
    }

    public function test_catalogue_needs_content_permission(): void
    {
        $language = Language::query()->create(['name_en' => 'French', 'name_native' => 'Français', 'code' => 'fr']);
        $this->actingAs($this->admin(Role::SUPPORT_REVIEWER), 'admin');

        $this->get('/admin/languages')->assertForbidden();
        $this->get('/admin/document-types')->assertForbidden();
        $this->post('/admin/languages', ['name_en' => 'X', 'name_native' => 'X', 'code' => 'xx'])->assertForbidden();
        $this->delete("/admin/languages/{$language->id}")->assertForbidden();
        $this->get('/admin')->assertDontSee(route('admin.languages.index'));
    }
}
