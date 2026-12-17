<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Entrar · SICODESK</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body>
<main class="desk-login">
    <div class="desk-login-card">
        <h1 class="desk-brand mb-1">sico<span>desk</span></h1>
        <p class="text-muted">Chamados de desenvolvimento e sustentação do SICODE.</p>

        @if (session('login_error'))
            <div class="alert alert-warning" role="alert">{{ session('login_error') }}</div>
        @endif

        @if ($people)
            <div class="alert alert-info py-2 small"><strong>Ambiente de teste.</strong> Escolha uma pessoa fictícia para ver o sistema com o perfil dela.</div>
            <form method="post" action="{{ route('login.demo') }}" class="d-grid gap-2">
                @csrf
                @forelse ($people as $person)
                    <button class="desk-person" name="user" value="{{ $person->id }}">
                        <span class="desk-avatar">{{ $person->initials() }}</span>
                        <span><strong>{{ $person->name }}</strong><small>{{ collect($person->roles)->map(fn ($r) => \App\Enums\Role::from($r)->label())->implode(', ') }} · {{ implode(' e ', $person->regions) }}</small></span>
                    </button>
                @empty
                    <p class="mb-0">Nenhuma pessoa cadastrada. Rode <code>php artisan db:seed --class=DemoSeeder</code>.</p>
                @endforelse
            </form>
        @else
            <a href="{{ route('login.redirect') }}" class="btn btn-primary btn-lg w-100"><i class="ri-shield-user-line" aria-hidden="true"></i> Entrar com a conta SICODE</a>
            <p class="small text-muted mt-3 mb-0">O mesmo acesso vale para o SICODE SP e ES.</p>
        @endif
    </div>
</main>
</body>
</html>
