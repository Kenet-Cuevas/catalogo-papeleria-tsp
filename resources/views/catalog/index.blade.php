<x-store-layout title="Catálogo">
    <header class="mb-7">
        <h1 class="text-4xl font-semibold tracking-tight sm:text-6xl">Catálogo de papelería</h1>
        <p class="mt-3 text-base text-muted-ink sm:text-lg">Consulta precios en pesos colombianos y revisa la disponibilidad de cada producto.</p>
    </header>

    @if ($errors->any()) <p role="alert" class="mb-3 text-red-800">{{ $errors->first() }}</p> @endif
    <livewire:product-catalog />
</x-store-layout>
