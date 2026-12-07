<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CartController extends Controller
{
    public function show(Request $request): View
    {
        $cart = $request->session()->get('cart', []);
        $products = Product::withTrashed()->whereKey(array_keys($cart))->orderBy('name')->get();
        $total = $products->sum(fn (Product $product) => $product->price_cop * $cart[$product->id]);

        return view('cart', compact('cart', 'products', 'total'));
    }

    public function add(Request $request, Product $product): RedirectResponse
    {
        $quantity = $this->quantity($request) + $request->session()->get("cart.$product->id", 0);

        return $this->saveQuantity($request, $product, $quantity);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        abort_unless($request->session()->has("cart.$product->id"), 404);

        return $this->saveQuantity($request, $product, $this->quantity($request));
    }

    private function quantity(Request $request): int
    {
        $request->validate(['quantity' => ['required', 'integer', 'between:1,2147483647']], [
            'quantity.*' => 'Indica una cantidad entera mayor que cero dentro del límite permitido.',
        ]);

        return $request->integer('quantity');
    }

    private function saveQuantity(Request $request, Product $product, int $quantity): RedirectResponse
    {
        $this->checkStock($product, $quantity);
        $request->session()->put("cart.$product->id", $quantity);

        return to_route('cart.show');
    }

    private function checkStock(Product $product, int $quantity): void
    {
        if ($quantity > $product->stock || $product->trashed()) {
            throw ValidationException::withMessages(['stock' => "Stock insuficiente para {$product->name}."]);
        }
    }

    public function remove(Request $request, int $id): RedirectResponse
    {
        $request->session()->forget("cart.$id");

        return to_route('cart.show');
    }

    public function confirm(Request $request): RedirectResponse
    {
        $cart = $request->session()->get('cart', []);
        if (empty($cart)) {
            return to_route('cart.show')->withErrors(['cart' => 'El carrito está vacío.']);
        }

        $order = DB::transaction(function () use ($request, $cart) {
            $products = Product::whereKey(array_keys($cart))->orderBy('id')->lockForUpdate()->get();
            if ($products->count() !== count($cart)) {
                throw ValidationException::withMessages(['stock' => 'Un producto ya no está disponible. Revisa tu carrito.']);
            }
            $order = Order::create(['user_id' => $request->user()->id]);
            foreach ($products as $product) {
                $quantity = $cart[$product->id];
                $this->checkStock($product, $quantity);
                $product->decrement('stock', $quantity);
                $order->items()->create([
                    'product_id' => $product->id,
                    'product_sku' => $product->sku,
                    'product_name' => $product->name,
                    'quantity' => $quantity,
                    'unit_price_cop' => $product->price_cop,
                ]);
            }

            return $order;
        }, 3);

        $request->session()->forget('cart');

        return to_route('cart.show')->with('status', "Pedido #{$order->id} confirmado.");
    }
}
