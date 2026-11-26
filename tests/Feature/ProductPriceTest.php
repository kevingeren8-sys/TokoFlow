<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductPriceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_change_price_and_history_is_saved(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['selling_price' => 3500]);

        $this->actingAs($admin)
            ->from("/products/{$product->id}")
            ->put("/products/{$product->id}/price", ['selling_price' => 4000])
            ->assertRedirect("/products/{$product->id}")
            ->assertSessionHas('success');

        $this->assertSame(4000, $product->fresh()->selling_price);
        $this->assertDatabaseHas('product_price_histories', [
            'product_id' => $product->id,
            'user_id' => $admin->id,
            'old_price' => 3500,
            'new_price' => 4000,
        ]);
    }

    public function test_history_is_shown_on_product_page(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Bu Pemilik']);
        $product = Product::factory()->create(['selling_price' => 3500]);

        $this->actingAs($admin)->put("/products/{$product->id}/price", ['selling_price' => 4000]);

        $this->actingAs($admin)->get("/products/{$product->id}")
            ->assertOk()
            ->assertSee('Rp 3.500')
            ->assertSee('Rp 4.000')
            ->assertSee('Bu Pemilik');
    }

    public function test_same_price_does_not_create_history(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['selling_price' => 3500]);

        $this->actingAs($admin)->put("/products/{$product->id}/price", ['selling_price' => 3500])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('product_price_histories', 0);
    }

    public function test_price_must_be_a_whole_number(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['selling_price' => 3500]);

        $this->actingAs($admin)->put("/products/{$product->id}/price", ['selling_price' => '3500.50'])
            ->assertSessionHasErrors('selling_price');

        $this->assertSame(3500, $product->fresh()->selling_price);
    }

    public function test_kasir_cannot_change_price(): void
    {
        $kasir = User::factory()->create();
        $product = Product::factory()->create(['selling_price' => 3500]);

        $this->actingAs($kasir)->put("/products/{$product->id}/price", ['selling_price' => 1000])
            ->assertForbidden();

        $this->assertSame(3500, $product->fresh()->selling_price);
        $this->assertDatabaseCount('product_price_histories', 0);
    }
}
