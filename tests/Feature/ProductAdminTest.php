<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\KicfCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_and_retires_a_catalog_product_preserving_its_order(): void
    {
        $this->seed(KicfCatalogSeeder::class);
        $originals = Product::orderBy('id')->pluck('sku')->all();
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get(route('home'))->assertSee(route('admin.products.index'));
        $this->get(route('admin.products.index'))->assertSeeInOrder([route('admin.products.index'), 'aria-current="page"', 'Administración'], false);
        $fields = [
            'sku' => 'CP16', 'name' => 'Temporal CP16', 'category_id' => Category::firstOrFail()->id,
            'color' => 'Rojo', 'material' => 'Papel', 'description' => 'Prueba de retiro',
            'price_cop' => 1500, 'stock' => 2,
        ];
        $this->post(route('admin.products.store'), $fields)->assertSessionHasNoErrors()->assertRedirect(route('admin.products.index'));
        $product = Product::where('sku', 'CP16')->firstOrFail();
        $this->get(route('catalog.index'))->assertSee($product->name);
        $this->post(route('cart.add', $product), ['quantity' => 1]);
        $this->post(route('cart.confirm'))->assertSessionHasNoErrors();
        $this->delete(route('admin.products.destroy', $product))->assertRedirect(route('admin.products.index'));
        $this->assertSoftDeleted($product);
        $this->get(route('catalog.index'))->assertDontSee($product->name);
        $this->get(route('catalog.show', 'CP16'))->assertNotFound();
        $line = OrderItem::sole();
        $this->assertSame($product->id, $line->product->id);
        $this->assertSame($admin->id, $line->order->user_id);
        $this->assertSame(['CP16', 'Temporal CP16', 1, 1500], [$line->product_sku, $line->product_name, $line->quantity, $line->unit_price_cop]);
        $this->assertSame($originals, Product::orderBy('id')->pluck('sku')->all());
        $this->post(route('admin.products.store'), $fields)->assertSessionHasErrors('sku');
    }

    public function test_customer_cannot_access_the_panel_create_or_retire_even_by_direct_request(): void
    {
        $this->seed(KicfCatalogSeeder::class);
        $product = Product::firstOrFail();
        $this->get(route('admin.products.index'))->assertRedirect(route('login'));
        $password = bin2hex(random_bytes(16));
        $this->post(route('register.store'), [
            'name' => 'Cliente CP17', 'email' => fake()->safeEmail(), 'password' => $password,
            'password_confirmation' => $password, 'is_admin' => true,
        ])->assertSessionHasNoErrors();
        $this->get(route('home'))->assertDontSee(route('admin.products.index'));
        $this->get(route('admin.products.index'))->assertForbidden();
        $this->post(route('admin.products.store'), ['sku' => 'CP17'])->assertForbidden();
        $this->delete(route('admin.products.destroy', $product))->assertForbidden();
        $this->assertFalse($product->fresh()->trashed());
        $this->assertDatabaseCount('products', 20);
    }
}
