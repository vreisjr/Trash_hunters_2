{{--
    Trash Hunters — Blade template
    Uso: salve em resources/views/trash-hunters.blade.php e copie
    trash-hunters-design.css para public/ do projeto Laravel.
    Rota: Route::view('/', 'trash-hunters');
--}}
@php
    $icons = [
        'arrow' => '<path d="M5 12h13M13 7l5 5-5 5"/>',
        'pin' => '<path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.4"/>',
        'leaf' => '<path d="M19.5 4.5C11 4.5 5.2 8.8 5.2 14.1c0 3 2.2 5.4 5.4 5.4 5.9 0 8.9-6.4 8.9-15Z"/><path d="M4.5 20c2.7-4.6 6.4-7.6 11.1-9.2"/>',
        'bottle' => '<path d="M9 3h6M10 3v5l-2.5 3v8.5c0 .8.7 1.5 1.5 1.5h6c.8 0 1.5-.7 1.5-1.5V11L14 8V3"/><path d="M8 13h8"/>',
        'paper' => '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v5h4M9 12h6M9 16h6"/>',
        'glass' => '<path d="M8 3h8l-1 18H9zM8.5 8h7"/>',
        'can' => '<path d="M8 4c0-1.1 8-1.1 8 0v16c0 1.1-8 1.1-8 0z"/><path d="M8 4c0 1.1 8 1.1 8 0M8 19c0-1.1 8-1.1 8 0"/>',
        'battery' => '<rect x="5" y="6" width="14" height="13" rx="2"/><path d="M9 6V3h6v3M12.8 9.5 10 14h2.4l-1.2 3.5 3-4.6h-2.4z"/>',
        'plastic' => '<path d="M9 3h6v4l2 2v11H7V9l2-2zM9 7h6M7 12h10"/>',
        'recycle' => '<path d="m8.5 6.2 2-3.2 2 3.2M10.5 3l3.6 6.1H20"/><path d="m18 8.2 3.7.1-.9 3.6M21.7 8.3l-3.6 6.2 2.1 3.6"/><path d="m19.4 17.6-1.7 3.3-3-2.3M17.7 20.9h-7.2l-2.1-3.6"/><path d="m9.2 18.3-2 3.1-2-3M7.2 21.4l-3.6-6.2 2-3.6"/>',
    ];

    $categories = [
        ['id' => 'plastic', 'label' => 'Plástico', 'icon' => 'plastic', 'accent' => 'red', 'count' => '4 itens',
         'title' => 'Plásticos que ganham uma nova vida',
         'description' => 'Lave, seque e reduza o volume. Tampas podem ser separadas para facilitar a triagem.',
         'items' => [
            ['Garrafas PET', 'Retire o líquido e amasse', 'bottle'],
            ['Embalagens', 'Limpe restos de alimento', 'plastic'],
            ['Potes e tampas', 'Separe por tipo de plástico', 'recycle'],
         ]],
        ['id' => 'paper', 'label' => 'Papel', 'icon' => 'paper', 'accent' => 'blue', 'count' => '3 itens',
         'title' => 'Papel limpo volta para o ciclo',
         'description' => 'Mantenha papéis secos, sem gordura e sem resíduos orgânicos antes do descarte.',
         'items' => [
            ['Caixas', 'Desmonte e dobre', 'paper'],
            ['Jornais', 'Agrupe sem fita adesiva', 'paper'],
            ['Cadernos', 'Retire espirais de metal', 'paper'],
         ]],
        ['id' => 'glass', 'label' => 'Vidro', 'icon' => 'glass', 'accent' => 'mint', 'count' => '3 itens',
         'title' => 'Vidro separado com segurança',
         'description' => 'Embale peças quebradas, identifique o pacote e nunca misture vidro com lâmpadas.',
         'items' => [
            ['Garrafas', 'Retire tampas e rolhas', 'bottle'],
            ['Potes', 'Lave e deixe secar', 'glass'],
            ['Frascos', 'Esvazie completamente', 'glass'],
         ]],
        ['id' => 'metal', 'label' => 'Metal', 'icon' => 'can', 'accent' => 'silver', 'count' => '3 itens',
         'title' => 'Metais prontos para recomeçar',
         'description' => 'Separe latas, alumínio e pequenos objetos metálicos limpos e sem pontas expostas.',
         'items' => [
            ['Latas', 'Amasse com cuidado', 'can'],
            ['Alumínio', 'Mantenha limpo e seco', 'can'],
            ['Ferragens', 'Proteja as partes cortantes', 'recycle'],
         ]],
        ['id' => 'electronic', 'label' => 'Eletrônicos', 'icon' => 'battery', 'accent' => 'purple', 'count' => '3 itens',
         'title' => 'Eletrônicos pedem destino especial',
         'description' => 'Nunca descarte pilhas ou aparelhos no lixo comum. Procure um ponto certificado.',
         'items' => [
            ['Pilhas', 'Isole os polos com fita', 'battery'],
            ['Celulares', 'Apague seus dados pessoais', 'battery'],
            ['Cabos', 'Enrole e mantenha secos', 'recycle'],
         ]],
    ];

    $icon = fn (string $name, int $size = 24) =>
        '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
        .'stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$icons[$name].'</svg>';

    $logo = '<svg class="brand-logo" viewBox="0 0 64 64" fill="none" aria-hidden="true">'
        .'<path class="brand-logo-arrow brand-logo-arrow-cyan" d="M25 15C29 9 40 10 43 20"/>'
        .'<path class="brand-logo-head brand-logo-head-cyan" d="M50.4 17 35.6 23 47.4 31.2Z"/>'
        .'<path class="brand-logo-arrow brand-logo-arrow-lime" d="M53 38C55 50 48 54 42 54"/>'
        .'<path class="brand-logo-head brand-logo-head-lime" d="M42 47V61L31 54Z"/>'
        .'<path class="brand-logo-arrow brand-logo-arrow-green" d="M22 51C11 53 7 45 13 37"/>'
        .'<path class="brand-logo-head brand-logo-head-green" d="M19.6 39.5 6.4 34.5 17.2 25.7Z"/>'
        .'</svg>';
@endphp
<!DOCTYPE html>
<html lang="pt-BR" class="trash-hunters-welcome">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Trash Hunters</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="trash-hunters-welcome">
<main>
    <nav class="topbar" aria-label="Navegação principal">
        <a class="brand" href="#inicio" aria-label="Trash Hunters, início">
            <span class="brand-mark">{!! $logo !!}</span>
            <span>Trash Hunters</span>
        </a>
        <div class="nav-links">
            <a href="#materiais">Materiais</a>
            <a href="#impacto">Nosso impacto</a>
            <a href="#pontos">Pontos de coleta</a>
        </div>
        @auth
            <a class="nav-action" href="/dashboard">Meu Marketplace {!! $icon('arrow', 18) !!}</a>
        @else
            <a class="nav-action" href="{{ route('login') }}">Entrar {!! $icon('arrow', 18) !!}</a>
        @endauth
    </nav>

    <section class="hero" id="inicio">
        <div class="hero-copy">
            <div class="eyebrow"><span class="eyebrow-dot"></span>Reciclar começa por saber</div>
            <h1>Caçamos <span>desperdício.</span><br>Encontramos futuro.</h1>
            <p>Um guia simples para separar, preparar e dar o destino certo a cada material reciclável.</p>
            <div class="hero-actions">
                <a class="primary-action" href="/dashboard">Explorar materiais {!! $icon('arrow', 19) !!}</a>
                <span class="hero-note">Informação que vira ação.</span>
            </div>
        </div>
        <div class="hero-art" aria-label="Ilustração abstrata de materiais recicláveis">
            <div class="orbit-label">Tudo pode recomeçar</div>
            <div class="art-card art-paper">{!! $icon('paper', 45) !!}<span>Papel</span></div>
            <div class="art-card art-bottle">{!! $icon('bottle', 54) !!}<span>Plástico</span></div>
            <div class="art-card art-can">{!! $icon('can', 46) !!}<span>Metal</span></div>
            <div class="recycle-core">{!! $icon('recycle', 64) !!}</div>
            <div class="art-leaf">{!! $icon('leaf', 54) !!}</div>
        </div>
    </section>

    <section class="impact-strip" id="impacto">
        <div><strong>97%</strong><span>do alumínio pode ser reciclado</span></div>
        <div><strong>5×</strong><span>menos energia para reciclar</span></div>
        <div><strong>1 ação</strong><span>já muda o caminho do resíduo</span></div>
    </section>

    <section class="materials-section" id="materiais">
        <div class="section-heading">
            <div>
                <span class="section-kicker">Explore por material</span>
                <h2>O que você vai descartar hoje?</h2>
            </div>
            <p>Escolha uma categoria e descubra como preparar cada item para a reciclagem.</p>
        </div>

        <div class="category-tabs" role="tablist" aria-label="Tipos de lixo reciclável">
            @foreach ($categories as $category)
                <button class="category-tab {{ $loop->first ? 'active' : '' }}" type="button" role="tab"
                        data-tab="{{ $category['id'] }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                        aria-controls="category-panel-{{ $category['id'] }}">
                    {!! $icon($category['icon'], 21) !!}
                    {{ $category['label'] }}
                </button>
            @endforeach
        </div>

        @foreach ($categories as $category)
            <div class="category-panel accent-{{ $category['accent'] }}" id="category-panel-{{ $category['id'] }}"
                 role="tabpanel" data-panel="{{ $category['id'] }}" @if (! $loop->first) hidden @endif>
                <div class="panel-intro">
                    <div class="panel-count">{{ $category['count'] }}</div>
                    <h3>{{ $category['title'] }}</h3>
                    <p>{{ $category['description'] }}</p>
                    <a href="#pontos">Ver pontos de coleta {!! $icon('arrow', 18) !!}</a>
                </div>
                <div class="item-grid">
                    @foreach ($category['items'] as [$name, $tip, $itemIcon])
                        <article class="material-card">
                            <span class="item-number">0{{ $loop->iteration }}</span>
                            <div class="item-icon">{!! $icon($itemIcon, 34) !!}</div>
                            <h4>{{ $name }}</h4>
                            <p>{{ $tip }}</p>
                            <span class="card-arrow">{!! $icon('arrow', 19) !!}</span>
                        </article>
                    @endforeach
                </div>
            </div>
        @endforeach
    </section>

    <section class="dropoff-section" id="pontos">
        <div class="dropoff-map" aria-hidden="true">
            <div class="map-line line-one"></div>
            <div class="map-line line-two"></div>
            @foreach (['one', 'two', 'three'] as $pin)
                <span class="map-pin pin-{{ $pin }}">{!! $icon('pin', 27) !!}</span>
            @endforeach
        </div>
        <div class="dropoff-copy">
            <span class="section-kicker light">Perto de você</span>
            <h2>Seu resíduo tem um destino melhor.</h2>
            <p>Encontre ecopontos, cooperativas e locais de coleta seletiva na sua região.</p>
            <a class="light-action" href="#inicio">Buscar ponto de coleta {!! $icon('arrow', 19) !!}</a>
        </div>
    </section>

    <footer>
        <a class="brand footer-brand" href="#inicio">
            <span class="brand-mark">{!! $logo !!}</span>
            <span>Trash Hunters</span>
        </a>
        <p>Menos lixo. Mais ciclos. Um planeta mais vivo.</p>
        <span class="footer-meta">Projeto educacional sobre reciclagem</span>
    </footer>
</main>

<script>
    document.querySelectorAll('[data-tab]').forEach(function (tab) {
        tab.addEventListener('click', function () {
            var id = tab.dataset.tab;
            document.querySelectorAll('[data-tab]').forEach(function (t) {
                var on = t === tab;
                t.classList.toggle('active', on);
                t.setAttribute('aria-selected', on ? 'true' : 'false');
            });
            document.querySelectorAll('[data-panel]').forEach(function (p) {
                p.hidden = p.dataset.panel !== id;
            });
        });
    });
</script>
</body>
</html>
