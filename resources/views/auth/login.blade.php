<x-layouts.guest>
    <div class="w-full max-w-sm">
        <div class="mb-6 text-center">
            <div class="mx-auto mb-3 grid h-12 w-12 place-items-center rounded-2xl bg-indigo-600 text-xl font-bold text-white">$</div>
            <h1 class="text-xl font-bold">{{ config('app.name') }}</h1>
            <p class="text-sm text-slate-500">Cajas, deudas e inversiones</p>
        </div>
        <form method="POST" action="{{ route('login.store') }}" class="card card-pad space-y-4">
            @csrf
            <div>
                <label class="label" for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="input">
                @error('email')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label" for="password">Contraseña</label>
                <input id="password" name="password" type="password" required autocomplete="current-password" class="input">
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remember" value="1" checked class="rounded"> Mantener sesión iniciada</label>
            <button class="btn btn-primary w-full">Ingresar</button>
        </form>
    </div>
</x-layouts.guest>
