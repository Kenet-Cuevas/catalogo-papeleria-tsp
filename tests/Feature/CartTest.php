<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\KicfCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(KicfCatalogSeeder::class);
    }

    public function test_guest_cart_accumulates_validates_updates_and_removes(): void
    {
        $product = Product::firstOrFail();
        $product->update(['stock' => 4, 'price_cop' => 2500]);
        $add = route('cart.add', $product);
        $this->post($add, ['quantity' => 2, 'price_cop' => 1])->assertRedirect(route('cart.show'));
        $this->post($add, ['quantity' => 1])->assertSessionHas("cart.$product->id", 3);
        $this->post($add, ['quantity' => 2])->assertSessionHasErrors('stock')->assertSessionHas("cart.$product->id", 3);
        $this->get(route('cart.show'))->assertSee('Total 7.500 COP')->assertSee('Iniciar sesión para confirmar');
        $update = route('cart.update', $product);
        $this->patch($update, ['quantity' => 0])->assertSessionHasErrors('quantity');
        $this->patch($update, ['quantity' => 5])->assertSessionHasErrors('stock');
        $this->patch($update, ['quantity' => 4])->assertSessionHas("cart.$product->id", 4);
        $this->post(route('cart.confirm'))->assertRedirect(route('login'));
        $this->assertDatabaseCount('orders', 0);
        $this->delete(route('cart.remove', $product))->assertSessionMissing("cart.$product->id");
        $this->assertSame(4, $product->fresh()->stock);
    }

    public function test_confirmation_uses_current_prices_and_rolls_back_all_lines_on_stock_failure(): void
    {
        [$first, $second] = Product::orderBy('id')->limit(2)->get();
        $user = User::factory()->create();
        foreach ([$first, $second] as $product) {
            $product->update(['stock' => 5]);
            $this->post(route('cart.add', $product), ['quantity' => 2]);
        }
        $second->update(['stock' => 1]);
        $this->actingAs($user)->post(route('cart.confirm'))->assertSessionHasErrors('stock');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertSame(5, $first->fresh()->stock);
        $second->update(['stock' => 2, 'price_cop' => 1300]);
        $this->post(route('cart.confirm'))->assertSessionMissing('cart')->assertSessionHas('status');
        $this->assertDatabaseHas('orders', ['user_id' => $user->id]);
        $this->assertDatabaseHas('order_items', ['product_id' => $second->id, 'quantity' => 2, 'unit_price_cop' => 1300]);
        $this->assertSame(3, $first->fresh()->stock);
        $this->assertSame(0, $second->fresh()->stock);
        $this->post(route('cart.confirm'))->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('products', 20);
    }
}
