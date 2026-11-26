<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    private function productData(array $overrides = []): array
    {
        return array_merge([
            'code' => '089686010947',
            'name' => 'Indomie Goreng',
            'category_id' => Category::factory()->create()->id,
            'unit' => 'bungkus',
            'selling_price' => 3500,
            'min_stock' => 10,
            'is_active' => '1',
        ], $overrides);
    }

    public function test_admin_can_create_product_with_barcode_and_leading_zero_is_kept(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post('/products', $this->productData());

        $product = Product::first();
        $response->assertRedirect("/products/{$product->id}");
        $this->assertSame('089686010947', $product->code);
        $this->assertSame(3500, $product->selling_price);
        $this->assertSame(0, $product->fresh()->stock);
    }

    public function test_empty_code_gets_automatic_tf_code(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/products', $this->productData(['code' => '', 'name' => 'Telur Ayam']));
        $this->actingAs($admin)->post('/products', $this->productData(['code' => null, 'name' => 'Beras Curah']));

        $this->assertSame('TF0001', Product::where('name', 'Telur Ayam')->value('code'));
        $this->assertSame('TF0002', Product::where('name', 'Beras Curah')->value('code'));
    }

    public function test_code_must_be_unique(): void
    {
        Product::factory()->create(['code' => '089686010947']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/products', $this->productData())
            ->assertSessionHasErrors('code');
    }

    public function test_stock_cannot_be_set_from_the_form(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/products', $this->productData(['stock' => 100]));

        $this->assertSame(0, Product::first()->fresh()->stock);
    }

    public function test_admin_can_update_product_without_changing_price_or_stock(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['selling_price' => 3500]);
        $newCategory = Category::factory()->create();

        $this->actingAs($admin)->put("/products/{$product->id}", [
            'code' => '0012345',
            'name' => 'Nama Baru',
            'category_id' => $newCategory->id,
            'unit' => 'dus',
            'min_stock' => 3,
            'selling_price' => 999,
            'stock' => 50,
        ])->assertRedirect("/products/{$product->id}");

        $product->refresh();
        $this->assertSame('0012345', $product->code);
        $this->assertSame('Nama Baru', $product->name);
        $this->assertSame($newCategory->id, $product->category_id);
        $this->assertFalse($product->is_active);
        $this->assertSame(3500, $product->selling_price);
        $this->assertSame(0, $product->stock);
    }

    public function test_admin_can_open_product_pages(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $this->actingAs($admin)->get('/products')->assertOk()->assertSee($product->name);
        $this->actingAs($admin)->get('/products/create')->assertOk()->assertSee('TF0001');
        $this->actingAs($admin)->get("/products/{$product->id}")->assertOk();
        $this->actingAs($admin)->get("/products/{$product->id}/edit")->assertOk();
    }

    public function test_kasir_can_view_products_read_only(): void
    {
        $kasir = User::factory()->create();
        $product = Product::factory()->create();

        $this->actingAs($kasir)->get('/products')->assertOk()->assertSee($product->name)->assertDontSee('Tambah Produk');
        $this->actingAs($kasir)->get("/products/{$product->id}")->assertOk()->assertDontSee('Ubah harga jual');
    }

    public function test_kasir_cannot_create_or_edit_products(): void
    {
        $kasir = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Asli']);

        $this->actingAs($kasir)->get('/products/create')->assertForbidden();
        $this->actingAs($kasir)->post('/products', $this->productData())->assertForbidden();
        $this->actingAs($kasir)->get("/products/{$product->id}/edit")->assertForbidden();
        $this->actingAs($kasir)->put("/products/{$product->id}", [
            'code' => $product->code,
            'name' => 'Diubah Kasir',
            'category_id' => $product->category_id,
            'unit' => 'pcs',
            'min_stock' => 1,
        ])->assertForbidden();

        $this->assertSame('Asli', $product->fresh()->name);
        $this->assertDatabaseCount('products', 1);
    }

    public function test_guest_cannot_view_products(): void
    {
        $this->get('/products')->assertRedirect('/login');
    }

    public function test_products_can_be_searched_by_name_or_code(): void
    {
        $user = User::factory()->create();
        Product::factory()->create(['name' => 'Indomie Goreng', 'code' => '089686010947']);
        Product::factory()->create(['name' => 'Aqua 600ml', 'code' => '8886008101053']);

        $this->actingAs($user)->get('/products?search=indomie')
            ->assertSee('Indomie Goreng')->assertDontSee('Aqua 600ml');

        $this->actingAs($user)->get('/products?search=8886008101053')
            ->assertSee('Aqua 600ml')->assertDontSee('Indomie Goreng');
    }

    public function test_low_stock_filter_shows_products_at_or_below_minimum(): void
    {
        $user = User::factory()->create();

        $low = Product::factory()->create(['name' => 'Gula Pasir', 'min_stock' => 5]);
        $low->forceFill(['stock' => 5])->save();

        $enough = Product::factory()->create(['name' => 'Kopi Sachet', 'min_stock' => 5]);
        $enough->forceFill(['stock' => 20])->save();

        $this->actingAs($user)->get('/products?low_stock=1')
            ->assertOk()
            ->assertSee('Gula Pasir')
            ->assertDontSee('Kopi Sachet');
    }

    public function test_inactive_products_are_hidden_by_default(): void
    {
        $user = User::factory()->create();
        Product::factory()->create(['name' => 'Produk Aktif']);
        Product::factory()->inactive()->create(['name' => 'Produk Lama']);

        $this->actingAs($user)->get('/products')
            ->assertSee('Produk Aktif')->assertDontSee('Produk Lama');

        $this->actingAs($user)->get('/products?status=nonaktif')
            ->assertSee('Produk Lama')->assertDontSee('Produk Aktif');
    }
}
