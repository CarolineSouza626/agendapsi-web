<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

if (currentUser()) {
    redirect('index.php');
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrf();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $senha = (string) ($_POST['senha'] ?? '');

    $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE email = ? AND ativo = 1 LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($senha, $user['senha_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'nome' => $user['nome'],
            'email' => $user['email'],
            'perfil' => $user['perfil'],
        ];
        audit($pdo, 'login', 'sessao');
        $target = (string) ($_SESSION['intended_url'] ?? 'index.php');
        unset($_SESSION['intended_url']);
        redirect(str_starts_with($target, '/') ? ltrim($target, '/') : $target);
    }

    $error = 'E-mail ou senha inválidos.';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entrar | AgendaPsi</title>
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="login-page">
<main class="login-shell">
    <section class="login-panel">
        <div class="brand login-brand">
            <span class="brand-mark">AP</span>
            <div><strong>AgendaPsi</strong><small>Clínica de Psicologia</small></div>
        </div>
        <div class="login-heading">
            <span class="section-kicker">Acesso seguro</span>
            <h1>Bem-vindo de volta</h1>
            <p>Entre para acessar a rotina administrativa da clínica.</p>
        </div>
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <div class="form-group">
                <label for="email">E-mail</label>
                <input id="email" name="email" type="email" required autocomplete="username" value="admin@agendapsi.local">
            </div>
            <div class="form-group">
                <label for="senha">Senha</label>
                <input id="senha" name="senha" type="password" required autocomplete="current-password" value="admin123">
            </div>
            <button class="btn btn-primary login-button" type="submit">Entrar no sistema</button>
        </form>
        <p class="demo-access">Acesso inicial: admin@agendapsi.local / admin123</p>
    </section>
</main>
</body>
</html>
