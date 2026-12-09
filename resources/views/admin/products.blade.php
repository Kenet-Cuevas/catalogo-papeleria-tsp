<x-store-layout title="Administración de productos">
    <h1 class="mb-5 text-4xl font-semibold">Administración de productos</h1>
    @if (session('status')) <p role="status">{{ session('status') }}</p> @endif
    @if ($errors->any())
        <ul role="alert" class="text-red-800">
            @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
        </ul>
    @endif
    <form method="POST" action="{{ route('admin.products.store') }}" class="grid gap-4 rounded-xl border border-paper-line bg-white p-4 sm:grid-cols-2">
        @csrf
        @foreach (['sku' => 'SKU', 'name' => 'Nombre', 'color' => 'Color', 'material' => 'Material'] as $field => $label)
            <label>{{ $label }}<input required name="{{ $field }}" maxlength="{{ $field === 'sku' ? 64 : 255 }}" value="{{ old($field) }}" class="block w-full rounded border p-2"></label>
        @endforeach
        <label>Categoría<select required name="category_id" class="block w-full rounded border p-2">
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select></label>
        <label>Precio en COP<input required type="number" min="1" name="price_cop" value="{{ old('price_cop') }}" class="block w-full rounded border p-2"></label>
        <label>Existencias<input required type="number" min="0" name="stock" value="{{ old('stock') }}" class="block w-full rounded border p-2"></label>
        <label>Descripción<textarea required name="description" class="block w-full rounded border p-2">{{ old('description') }}</textarea></label>
        <button class="min-h-11 rounded-lg bg-pine px-4 font-semibold text-white">Crear producto</button>
    </form>
    <h2 class="my-4 text-2xl font-semibold">Productos activos</h2>
    <ul>
        @foreach ($products as $product)
            <li class="flex flex-wrap items-center justify-between gap-2 border-b border-paper-line py-2">
                <a class="underline" href="{{ route('catalog.show', $product->sku) }}">{{ $product->sku }} · {{ $product->name }}</a>
                <form method="POST" action="{{ route('admin.products.destroy', $product) }}">
                    @csrf @method('DELETE')
                    <button class="min-h-11 px-3 text-red-800" aria-label="Retirar {{ $product->name }}">Retirar</button>
                </form>
            </li>
        @endforeach
    </ul>
    {{ $products->links() }}
</x-store-layout>
