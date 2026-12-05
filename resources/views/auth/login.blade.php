<x-store-layout title="Iniciar sesión">
    <section class="mx-auto max-w-md rounded-xl border border-paper-line bg-white p-5 sm:p-8">
        <h1 class="text-2xl font-bold">Iniciar sesión</h1>

        <form method="POST" action="{{ route('login.store') }}" class="mt-6 grid gap-5">
            @csrf

            <div>
                <label for="email" class="block text-sm font-semibold">Correo electrónico</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" maxlength="255" required
                    class="mt-1 min-h-11 w-full rounded-lg border border-control-line px-3 py-2"
                    @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email')
                    <p id="email-error" class="mt-1 text-sm text-red-800" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold">Contraseña</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required
                    class="mt-1 min-h-11 w-full rounded-lg border border-control-line px-3 py-2"
                    @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                @error('password')
                    <p id="password-error" class="mt-1 text-sm text-red-800" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="min-h-11 rounded-lg bg-pine px-4 text-sm font-semibold text-white">Iniciar sesión</button>
        </form>

        <a href="{{ route('register') }}" class="mt-3 inline-flex min-h-11 items-center rounded text-sm font-semibold text-pine underline underline-offset-4">Crear cuenta</a>
    </section>
</x-store-layout>
