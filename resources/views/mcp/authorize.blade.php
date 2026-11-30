<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Otorisasi MCP - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-100 px-4 py-12 text-slate-900">
    <main class="mx-auto max-w-lg rounded-xl bg-white p-8 shadow-sm">
        <h1 class="text-2xl font-semibold">Izinkan akses MCP</h1>
        <p class="mt-3 text-sm text-slate-600">
            {{ $client->name }} meminta akses ke akun {{ $user->email }}.
            Periksa izin berikut sebelum melanjutkan.
        </p>

        <ul class="mt-6 space-y-2 rounded-lg bg-slate-50 p-4 text-sm">
            @foreach ($scopes as $scope)
                <li><strong>{{ $scope->id }}</strong> — {{ $scope->description }}</li>
            @endforeach
        </ul>

        <div class="mt-8 flex gap-3">
            <form method="POST" action="{{ route('passport.authorizations.deny') }}" class="flex-1">
                @csrf
                @method('DELETE')
                <input type="hidden" name="state" value="{{ request('state') }}">
                <input type="hidden" name="client_id" value="{{ request('client_id') }}">
                <input type="hidden" name="auth_token" value="{{ $authToken }}">
                <button type="submit" class="w-full rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium">
                    Tolak
                </button>
            </form>

            <form method="POST" action="{{ route('passport.authorizations.approve') }}" class="flex-1">
                @csrf
                <input type="hidden" name="state" value="{{ request('state') }}">
                <input type="hidden" name="client_id" value="{{ request('client_id') }}">
                <input type="hidden" name="auth_token" value="{{ $authToken }}">
                <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">
                    Izinkan
                </button>
            </form>
        </div>
    </main>
</body>
</html>
