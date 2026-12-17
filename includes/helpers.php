<?php
// Funções de apoio: segurança, formatação e regra de conflito de reservas.
// Autora: Patricia — projeto de estudo/portfólio.

function e($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function dinheiro(float $valor): string
{
    return 'R$ ' . number_format($valor, 2, ',', '.');
}

function dataBr(string $data): string
{
    $d = DateTimeImmutable::createFromFormat('Y-m-d', $data);
    return $d ? $d->format('d/m/Y') : $data;
}

function diariasEntre(string $checkin, string $checkout): int
{
    $a = new DateTimeImmutable($checkin);
    $b = new DateTimeImmutable($checkout);
    return (int) $a->diff($b)->days;
}

function statusReserva(string $status): string
{
    return [
        'pendente'   => 'Pendente',
        'confirmada' => 'Confirmada',
        'hospedado'  => 'Hospedado',
        'finalizada' => 'Finalizada',
        'cancelada'  => 'Cancelada',
    ][$status] ?? $status;
}

function statusQuarto(string $status): string
{
    return [
        'livre'      => 'Livre',
        'ocupado'    => 'Ocupado',
        'limpeza'    => 'Limpeza',
        'manutencao' => 'Manutenção',
    ][$status] ?? $status;
}

// Regra central: existe reserva ativa do mesmo quarto em datas que se cruzam?
// O check-out no mesmo dia do próximo check-in é permitido (não há cruzamento).
function quartoTemConflito(PDO $pdo, int $quartoId, string $checkin, string $checkout, ?int $ignorarReservaId = null): bool
{
    $sql = "SELECT COUNT(*) FROM reservas
            WHERE quarto_id = ?
              AND status IN ('pendente', 'confirmada', 'hospedado')
              AND checkin < ?
              AND checkout > ?";
    $params = [$quartoId, $checkout, $checkin];
    if ($ignorarReservaId !== null) {
        $sql .= " AND id <> ?";
        $params[] = $ignorarReservaId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn() > 0;
}

function gerarCodigoReserva(PDO $pdo): string
{
    do {
        $codigo = 'RES-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM reservas WHERE codigo = ?");
        $stmt->execute([$codigo]);
    } while ((int) $stmt->fetchColumn() > 0);
    return $codigo;
}

// --- Sessão e CSRF ---
function iniciarSessao(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function tokenCsrf(): string
{
    iniciarSessao();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function campoCsrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e(tokenCsrf()) . '">';
}

function csrfValido(): bool
{
    iniciarSessao();
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}

function logado(): bool
{
    iniciarSessao();
    return !empty($_SESSION['usuario_id']);
}

function exigirLogin(): void
{
    if (!logado()) {
        header('Location: index.php?p=login');
        exit;
    }
}

function flash(string $mensagem, string $tipo = 'ok'): void
{
    iniciarSessao();
    $_SESSION['flash'] = ['mensagem' => $mensagem, 'tipo' => $tipo];
}

function pegarFlash(): ?array
{
    iniciarSessao();
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function redirecionar(string $pagina): void
{
    header('Location: index.php?p=' . $pagina);
    exit;
}

// Valida datas de reserva; devolve mensagem de erro ou null se estiver tudo certo.
function validarDatas(string $checkin, string $checkout): ?string
{
    $a = DateTimeImmutable::createFromFormat('Y-m-d', $checkin);
    $b = DateTimeImmutable::createFromFormat('Y-m-d', $checkout);
    if (!$a || !$b) {
        return 'Informe as datas de check-in e check-out.';
    }
    if ($b <= $a) {
        return 'O check-out precisa ser depois do check-in (pelo menos 1 diária).';
    }
    return null;
}
