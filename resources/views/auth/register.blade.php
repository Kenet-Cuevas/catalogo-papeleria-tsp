<x-store-layout title="Crear cuenta">
    <section class="mx-auto max-w-md rounded-xl border border-paper-line bg-white p-5 sm:p-8">
        <h1 class="text-2xl font-bold">Crear cuenta</h1>

        <form method="POST" action="{{ route('register.store') }}" class="mt-6 grid gap-5">
            @csrf

            <div>
                <label for="name" class="block text-sm font-semibold">Nombre</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" maxlength="255" required
                    class="mt-1 min-h-11 w-full rounded-lg border border-control-line px-3 py-2"
                    @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                @error('name')
                    <p id="name-error" class="mt-1 text-sm text-red-800" role="alert">{{ $message }}</p>
                @enderror
            </div>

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
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required
                    class="mt-1 min-h-11 w-full rounded-lg border border-control-line px-3 py-2"
                    aria-describedby="password-help @error('password') password-error @enderror"
                    @error('password') aria-invalid="true" @enderror>
                <p id="password-help" class="mt-1 text-sm">Mínimo 8 caracteres.</p>
                @error('password')
                    <p id="password-error" class="mt-1 text-sm text-red-800" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-semibold">Confirmar contraseña</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required
                    class="mt-1 min-h-11 w-full rounded-lg border border-control-line px-3 py-2">
            </div>

            <button type="submit" class="min-h-11 rounded-lg bg-pine px-4 text-sm font-semibold text-white">Crear cuenta</button>
        </form>

        <a href="{{ route('login') }}" class="mt-3 inline-flex min-h-11 items-center rounded text-sm font-semibold text-pine underline underline-offset-4">Iniciar sesión</a>
    </section>
</x-store-layout>
