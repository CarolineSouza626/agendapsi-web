<?php

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function validateCsrf(): void
{
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals(csrfToken(), $token)) {
        http_response_code(419);
        exit('Sessão expirada. Atualize a página e tente novamente.');
    }
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function pullFlash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return is_array($flash) ? $flash : null;
}

function formatDateBr(?string $date): string
{
    if (!$date) {
        return '—';
    }

    $parsed = DateTimeImmutable::createFromFormat('Y-m-d', $date);

    return $parsed ? $parsed->format('d/m/Y') : $date;
}

function statusClass(string $status): string
{
    return match ($status) {
        'Confirmada' => 'badge-success',
        'Realizada' => 'badge-primary',
        'Cancelada' => 'badge-danger',
        'Não compareceu' => 'badge-warning',
        default => 'badge-neutral',
    };
}

function old(string $field, string $default = ''): string
{
    return e((string) ($_POST[$field] ?? $default));
}

function currentUser(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}

function requireAuth(): void
{
    if (!currentUser()) {
        $_SESSION['intended_url'] = $_SERVER['REQUEST_URI'] ?? 'index.php';
        redirect('login.php');
    }
}

function audit(PDO $pdo, string $action, string $entity, ?int $entityId = null, ?string $details = null): void
{
    $user = currentUser();
    $stmt = $pdo->prepare(
        'INSERT INTO auditoria (usuario_id, acao, entidade, entidade_id, detalhes) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$user['id'] ?? null, $action, $entity, $entityId, $details]);
}
