<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductAdminController extends Controller
{
    public function index(): View
    {
        return view('admin.products', [
            'categories' => Category::orderBy('name')->get(),
            'products' => Product::orderByDesc('id')->paginate(25),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $fields = $request->validate([
            'sku' => ['required', 'string', 'max:64', 'regex:/^[A-Z0-9][A-Z0-9_-]*$/D', 'unique:products,sku'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'color' => ['required', 'string', 'max:255'],
            'material' => ['required', 'string', 'max:255'],
            'price_cop' => ['required', 'integer', 'between:1,2147483647'],
            'stock' => ['required', 'integer', 'between:0,2147483647'],
        ], [
            'required' => 'Completa el campo :attribute.',
            'sku.regex' => 'Usa letras mayúsculas, números, guiones o guiones bajos para el SKU.',
            'sku.unique' => 'El SKU ya está registrado.',
        ]);

        try {
            Product::create($fields + ['image_path' => '']);
        } catch (UniqueConstraintViolationException) {
            return back()->withInput()->withErrors(['sku' => 'El SKU ya está registrado.']);
        }

        return to_route('admin.products.index')->with('status', 'Producto creado.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return to_route('admin.products.index')->with('status', 'Producto retirado del catálogo.');
    }
}
