<x-store-layout title="Carrito">
    <h1 class="mb-5 text-4xl font-semibold">Carrito</h1>
    @if (session('status')) <p role="status">{{ session('status') }}</p> @endif
    @if ($errors->any()) <p role="alert" class="text-red-800">{{ $errors->first() }}</p> @endif
    @forelse ($products as $product)
        <article class="mb-3 rounded-xl border border-paper-line bg-white p-4">
            <h2 class="text-lg font-semibold">{{ $product->name }}</h2>
            <p>{{ number_format($product->price_cop, 0, ',', '.') }} COP por unidad · Subtotal {{ number_format($product->price_cop * $cart[$product->id], 0, ',', '.') }} COP</p>
            <p>{{ $product->trashed() ? 'Producto retirado' : "Disponibles: {$product->stock}" }}</p>
            <div class="mt-2 flex flex-wrap items-center gap-4">
                @unless ($product->trashed())
                    <form method="POST" action="{{ route('cart.update', $product) }}">
                        @csrf @method('PATCH')
                        <label>Cantidad <input class="w-20 rounded border p-2" type="number" name="quantity" min="1" required value="{{ $cart[$product->id] }}"></label>
                        <button class="min-h-11 px-2 font-semibold text-pine">Actualizar</button>
                    </form>
                @endunless
                <form method="POST" action="{{ route('cart.remove', $product->id) }}">
                    @csrf @method('DELETE')
                    <button class="min-h-11 px-2 underline">Quitar</button>
                </form>
            </div>
        </article>
    @empty
        <p>El carrito está vacío.</p>
    @endforelse
    @if ($products->isNotEmpty())
        <p class="my-4 text-xl font-semibold">Total {{ number_format($total, 0, ',', '.') }} COP</p>
        @auth
            <form method="POST" action="{{ route('cart.confirm') }}">
                @csrf
                <button class="min-h-11 rounded-lg bg-pine px-4 font-semibold text-white">Confirmar pedido</button>
            </form>
        @else
            <a class="font-semibold underline" href="{{ route('login') }}">Iniciar sesión para confirmar</a>
        @endauth
    @endif
    <a class="mt-4 inline-block underline" href="{{ route('catalog.index') }}">Seguir comprando</a>
</x-store-layout>
