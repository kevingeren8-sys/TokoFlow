<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_categories(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/categories')->assertOk();

        $this->actingAs($admin)->post('/categories', ['name' => 'Minuman'])->assertRedirect('/categories');
        $category = Category::where('name', 'Minuman')->firstOrFail();

        $this->actingAs($admin)->get("/categories/{$category->id}/edit")->assertOk();
        $this->actingAs($admin)->put("/categories/{$category->id}", ['name' => 'Minuman Dingin']);
        $this->assertSame('Minuman Dingin', $category->fresh()->name);

        $this->actingAs($admin)->delete("/categories/{$category->id}");
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_category_name_must_be_unique(): void
    {
        $admin = User::factory()->admin()->create();
        Category::factory()->create(['name' => 'Minuman']);

        $this->actingAs($admin)->post('/categories', ['name' => 'Minuman'])
            ->assertSessionHasErrors('name');
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $this->actingAs($admin)->delete("/categories/{$product->category_id}")
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $product->category_id]);
    }

    public function test_kasir_cannot_manage_categories(): void
    {
        $kasir = User::factory()->create();
        $category = Category::factory()->create(['name' => 'Snack']);

        $this->actingAs($kasir)->get('/categories')->assertForbidden();
        $this->actingAs($kasir)->post('/categories', ['name' => 'Baru'])->assertForbidden();
        $this->actingAs($kasir)->get("/categories/{$category->id}/edit")->assertForbidden();
        $this->actingAs($kasir)->put("/categories/{$category->id}", ['name' => 'Ganti'])->assertForbidden();
        $this->actingAs($kasir)->delete("/categories/{$category->id}")->assertForbidden();

        $this->assertSame('Snack', $category->fresh()->name);
        $this->assertDatabaseCount('categories', 1);
    }
}
