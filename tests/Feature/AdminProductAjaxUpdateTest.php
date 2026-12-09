<?php

namespace Tests\Feature;

use App\Models\FurnitureProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProductAjaxUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_product_edits_as_json_without_a_redirect(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = $this->product();

        $response = $this->actingAs($admin)->putJson(route('admin.products.update', $product), [
            'name' => 'Updated Dining Table',
            'category' => 'Dining Table',
            'description' => 'Updated product description.',
            'wood_type' => 'Mahogany',
            'varnish_finish' => 'Natural',
            'style' => 'Modern',
            'price' => 27500,
            'width_cm' => 150,
            'depth_cm' => 85,
            'height_cm' => 76,
            'tags' => 'dining, updated',
            'status' => 'active',
        ]);

        $response->assertOk()->assertJsonPath('saved', true)->assertJsonPath('product.name', 'Updated Dining Table');
        $this->assertNull($response->headers->get('Location'));
        $this->assertDatabaseHas('furniture_products', [
            'id' => $product->id,
            'name' => 'Updated Dining Table',
            'description' => 'Updated product description.',
            'wood_type' => 'Mahogany',
            'price' => 27500,
        ]);
    }

    public function test_edit_page_uses_the_async_form_and_json_validation_keeps_the_record_unchanged(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = $this->product();

        $this->actingAs($admin)->get(route('admin.products.edit', ['product' => $product, 'page' => 5, 'q' => 'table']))
            ->assertOk()
            ->assertSee('data-product-edit-form', false)
            ->assertSee('page=5&amp;q=table', false);

        $this->putJson(route('admin.products.update', $product), [
            'name' => '',
            'category' => 'Dining Table',
            'description' => 'A description.',
            'wood_type' => 'Gmelina',
            'varnish_finish' => 'Natural',
            'style' => 'Modern',
            'price' => 22000,
            'status' => 'active',
        ])->assertUnprocessable()->assertJsonValidationErrors(['name']);

        $this->assertSame('Compact Dining Table', $product->fresh()->name);
    }

    private function product(): FurnitureProduct
    {
        return FurnitureProduct::create([
            'name' => 'Compact Dining Table',
            'slug' => 'compact-dining-table',
            'category' => 'Dining Table',
            'description' => 'A compact dining table.',
            'wood_type' => 'Gmelina',
            'varnish_finish' => 'Natural',
            'style' => 'Modern',
            'price' => 22000,
            'width_cm' => 140,
            'depth_cm' => 80,
            'height_cm' => 75,
            'tags' => ['dining'],
            'status' => 'active',
        ]);
    }
}
