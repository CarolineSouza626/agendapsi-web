<?php

declare(strict_types=1);

function renderHeader(string $title, string $active = ''): void
{
    $flash = pullFlash();
    $user = currentUser();
    $navItems = [
        'dashboard' => ['href' => 'index.php', 'icon' => '01', 'label' => 'Visão geral'],
        'agenda' => ['href' => 'agendamentos.php', 'icon' => '02', 'label' => 'Agenda'],
        'psicologos' => ['href' => 'psicologos.php', 'icon' => '03', 'label' => 'Profissionais'],
        'pacientes' => ['href' => 'pacientes.php', 'icon' => '04', 'label' => 'Pacientes'],
    ];
    ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#5f7867">
    <meta name="description" content="Gestão administrativa para clínicas de psicologia.">
    <title><?= e($title) ?> | AgendaPsi</title>
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="index.php" aria-label="Ir para a visão geral">
            <span class="brand-mark">AP</span>
            <div>
                <strong>AgendaPsi</strong>
                <small>Clínica de Psicologia</small>
            </div>
        </a>

        <p class="nav-label">Rotina da clínica</p>
        <nav class="nav-menu" aria-label="Menu principal">
            <?php foreach ($navItems as $key => $item): ?>
                <a class="<?= $active === $key ? 'active' : '' ?>" href="<?= e($item['href']) ?>">
                    <span class="nav-icon"><?= e($item['icon']) ?></span>
                    <?= e($item['label']) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-note">
            <span class="privacy-mark">LGPD</span>
            <div>
                <strong>Ambiente administrativo</strong>
                <span>Não inclua informações clínicas ou prontuários.</span>
            </div>
        </div>
    </aside>

    <div class="content-wrapper">
        <header class="topbar">
            <button class="menu-button" id="menuButton" type="button" aria-label="Abrir menu">
                <span></span><span></span><span></span>
            </button>
            <div class="page-title">
                <p class="eyebrow">AgendaPsi</p>
                <h1><?= e($title) ?></h1>
            </div>
            <div class="user-chip">
                <span class="avatar">AD</span>
                <div>
                    <strong><?= e($user['nome'] ?? 'Usuário') ?></strong>
                    <small><?= e(ucfirst($user['perfil'] ?? '')) ?></small>
                </div>
                <a class="logout-link" href="logout.php" title="Sair">Sair</a>
            </div>
        </header>

        <main class="main-content">
            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>" role="status">
                    <?= e($flash['message']) ?>
                </div>
            <?php endif; ?>
    <?php
}

function renderFooter(): void
{
    ?>
        </main>
    </div>
</div>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<script src="assets/js/app.js"></script>
</body>
</html>
    <?php
}
