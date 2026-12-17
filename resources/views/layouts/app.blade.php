<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title . ' · ' : '' }}SICODESK</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body>
    <header class="header fixed-top d-flex align-items-center gap-2">
        <button type="button" class="toggle-sidebar-btn" aria-label="Abrir ou fechar o menu"><i class="ri-menu-line" aria-hidden="true"></i></button>
        <a href="{{ route('home') }}" class="desk-brand">sico<span>desk</span></a>
        @unless (app()->isProduction())
            <span class="desk-env d-none d-md-inline">Ambiente de teste</span>
        @endunless

        <div class="ms-auto d-flex align-items-center gap-1">
            <a href="{{ route('tickets.create') }}" class="btn btn-light btn-sm fw-bold me-2"><i class="ri-add-line" aria-hidden="true"></i> <span class="d-none d-sm-inline">Abrir chamado</span></a>
            <button type="button" class="desk-top-btn" data-tour="busca.abrir" x-data @click="$dispatch('desk-search')" title="Buscar tela ou chamado (Ctrl+K)" aria-label="Buscar tela ou chamado"><i class="ri-search-line" aria-hidden="true"></i></button>
            <x-tour.launcher />
            <livewire:notification-bell />
            <div class="dropdown">
                <button type="button" class="desk-top-btn" data-bs-toggle="dropdown" aria-label="Sua conta"><span class="desk-avatar">{{ auth()->user()->initials() }}</span></button>
                <div class="dropdown-menu dropdown-menu-end p-3">
                    <strong>{{ auth()->user()->name }}</strong>
                    <div class="small text-muted mb-3">{{ collect(auth()->user()->roles)->map(fn ($r) => \App\Enums\Role::from($r)->label())->implode(', ') }} · {{ implode(' e ', auth()->user()->regions) }}</div>
                    <form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-outline-secondary btn-sm w-100"><i class="ri-logout-box-r-line" aria-hidden="true"></i> Sair</button></form>
                </div>
            </div>
        </div>
    </header>

    <x-nav.sidebar :nav="\App\Support\Menu\DeskNav::class" :route="request()->route()?->getName()" label="Menu do SICODESK" />

    <main id="main">{{ $slot }}</main>

    <dialog class="desk-search" x-data="deskSearch()" @desk-search.window="open()" data-screens="{{ json_encode(\App\Support\Menu\DeskNav::screens()) }}" aria-label="Buscar tela ou chamado">
        <input type="search" class="form-control" placeholder="Nome da tela ou número do chamado" aria-label="Buscar" x-model="term" @input="index = 0"
            @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.enter.prevent="go()">
        <ul>
            <template x-for="(screen, i) in results()" :key="screen.url">
                <li><a :href="screen.url" :class="{ 'is-active': i === index }"><i :class="screen.icon" aria-hidden="true"></i><span x-text="screen.label"></span><small x-text="screen.path"></small></a></li>
            </template>
        </ul>
        <p class="text-muted small text-center mb-0 mt-2" x-show="results().length === 0">Nada encontrado.</p>
    </dialog>

    <x-nav.pending-alert />

    @if (session('flash'))
        <div data-desk-flash="{{ session('flash') }}" hidden></div>
    @endif
</body>
</html>
