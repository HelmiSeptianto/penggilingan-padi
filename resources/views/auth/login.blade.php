<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    <main class="flex min-h-screen items-center justify-center px-4 py-10">
        <section class="w-full max-w-md rounded-2xl bg-white p-6 shadow-sm sm:p-8" aria-labelledby="login-title">
            <a href="{{ route('dashboard') }}" class="text-sm font-semibold text-emerald-700">Penggilingan Padi</a>
            <h1 id="login-title" class="mt-3 text-2xl font-bold">Masuk ke Dashboard</h1>
            <p class="mt-2 text-sm text-slate-600">Gunakan akun yang diberikan oleh administrator.</p>

            <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-5">
                @csrf

                <div>
                    <label for="email" class="mb-2 block text-sm font-medium">Email</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="email"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100"
                    >
                    @error('email')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div x-data="{ visible: false }">
                    <label for="password" class="mb-2 block text-sm font-medium">Password</label>
                    <div class="relative">
                        <input
                            id="password"
                            name="password"
                            x-bind:type="visible ? 'text' : 'password'"
                            required
                            autocomplete="current-password"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 pr-12 outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100"
                        >
                        <button
                            type="button"
                            x-on:click="visible = !visible"
                            class="absolute inset-y-0 right-3 my-auto text-xs font-semibold text-slate-600"
                            x-text="visible ? 'Sembunyi' : 'Lihat'"
                        ></button>
                    </div>
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-emerald-700">
                    Ingat saya
                </label>

                <button type="submit" class="w-full rounded-lg bg-emerald-700 px-4 py-3 font-semibold text-white hover:bg-emerald-800">
                    Masuk
                </button>
            </form>
        </section>
    </main>
</body>
</html>
