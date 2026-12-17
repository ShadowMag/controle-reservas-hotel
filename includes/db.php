<?php
// Conexão e criação automática do banco de dados SQLite.
// Autora: Patricia — projeto de estudo/portfólio.

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $pasta = dirname(__DIR__) . '/data';
    if (!is_dir($pasta)) {
        mkdir($pasta, 0775, true);
    }
    $pdo = new PDO('sqlite:' . $pasta . '/hotel.db');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
    criarTabelas($pdo);
    return $pdo;
}

function criarTabelas(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS usuarios (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        usuario TEXT NOT NULL UNIQUE,
        senha_hash TEXT NOT NULL,
        nome TEXT NOT NULL
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS quartos (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        numero TEXT NOT NULL UNIQUE,
        tipo TEXT NOT NULL,
        capacidade INTEGER NOT NULL DEFAULT 2,
        diaria REAL NOT NULL,
        status TEXT NOT NULL DEFAULT 'livre',
        descricao TEXT NOT NULL DEFAULT '',
        exemplo INTEGER NOT NULL DEFAULT 0
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS hospedes (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nome TEXT NOT NULL,
        email TEXT NOT NULL,
        telefone TEXT NOT NULL DEFAULT '',
        documento TEXT NOT NULL DEFAULT '',
        exemplo INTEGER NOT NULL DEFAULT 0
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS reservas (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        codigo TEXT NOT NULL UNIQUE,
        quarto_id INTEGER NOT NULL REFERENCES quartos(id),
        hospede_id INTEGER NOT NULL REFERENCES hospedes(id),
        checkin TEXT NOT NULL,
        checkout TEXT NOT NULL,
        hospedes_qtd INTEGER NOT NULL DEFAULT 1,
        status TEXT NOT NULL DEFAULT 'pendente',
        total REAL NOT NULL,
        criada_em TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        exemplo INTEGER NOT NULL DEFAULT 0
    )");

    // Usuário de demonstração da recepção (senha guardada apenas como hash).
    $existe = $pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
    if ((int) $existe === 0) {
        $stmt = $pdo->prepare("INSERT INTO usuarios (usuario, senha_hash, nome) VALUES (?, ?, ?)");
        $stmt->execute(['recepcao', password_hash('demo123', PASSWORD_DEFAULT), 'Recepção (demonstração)']);
    }

    // Dados fictícios de exemplo, com datas relativas a hoje para o painel nascer vivo.
    $quartos = (int) $pdo->query("SELECT COUNT(*) FROM quartos")->fetchColumn();
    if ($quartos === 0) {
        $listaQuartos = [
            ['101', 'Standard', 2, 180.00, 'livre', 'Quarto aconchegante com cama de casal, ar-condicionado e frigobar.'],
            ['102', 'Standard', 2, 180.00, 'livre', 'Quarto com cama de casal e vista para o jardim.'],
            ['201', 'Queen', 2, 260.00, 'ocupado', 'Cama queen, TV, ar-condicionado e mesa de trabalho.'],
            ['202', 'Queen com Varanda', 3, 320.00, 'livre', 'Cama queen, varanda privativa e vista para a piscina.'],
            ['203', 'Triplo', 3, 300.00, 'limpeza', 'Cama de casal e cama de solteiro, ideal para famílias.'],
            ['301', 'Suíte Master', 4, 520.00, 'livre', 'Suíte ampla com sala, hidromassagem e varanda panorâmica.'],
            ['302', 'Família', 5, 420.00, 'livre', 'Dois ambientes, acomoda até cinco pessoas com conforto.'],
            ['103', 'Standard', 1, 140.00, 'manutencao', 'Quarto individual, em manutenção programada.'],
        ];
        $stmt = $pdo->prepare("INSERT INTO quartos (numero, tipo, capacidade, diaria, status, descricao, exemplo) VALUES (?, ?, ?, ?, ?, ?, 1)");
        foreach ($listaQuartos as $q) {
            $stmt->execute($q);
        }

        $listaHospedes = [
            ['Maria Silva (exemplo)', 'maria.exemplo@email.com', '(61) 90000-0001', ''],
            ['João Santos (exemplo)', 'joao.exemplo@email.com', '(61) 90000-0002', ''],
            ['Ana Costa (exemplo)', 'ana.exemplo@email.com', '(61) 90000-0003', ''],
            ['Carlos Lima (exemplo)', 'carlos.exemplo@email.com', '(61) 90000-0004', ''],
        ];
        $stmt = $pdo->prepare("INSERT INTO hospedes (nome, email, telefone, documento, exemplo) VALUES (?, ?, ?, ?, 1)");
        foreach ($listaHospedes as $h) {
            $stmt->execute($h);
        }

        $hoje = new DateTimeImmutable('today');
        $dia = fn(int $n) => $hoje->modify(($n >= 0 ? '+' : '') . $n . ' days')->format('Y-m-d');
        // [quarto_id, hospede_id, checkin, checkout, qtd, status, diaria]
        $listaReservas = [
            [3, 1, $dia(-1), $dia(2), 2, 'hospedado', 260.00],     // hospedado agora
            [1, 2, $dia(0),  $dia(3), 2, 'confirmada', 180.00],    // chegada de hoje
            [4, 3, $dia(1),  $dia(4), 2, 'confirmada', 320.00],    // próxima chegada
            [6, 4, $dia(5),  $dia(8), 4, 'pendente', 520.00],      // aguardando confirmação
            [2, 1, $dia(-6), $dia(-3), 2, 'finalizada', 180.00],   // já encerrada (receita do mês)
            [7, 2, $dia(2),  $dia(6), 5, 'confirmada', 420.00],
        ];
        $stmt = $pdo->prepare("INSERT INTO reservas (codigo, quarto_id, hospede_id, checkin, checkout, hospedes_qtd, status, total, exemplo)
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)");
        foreach ($listaReservas as $i => $r) {
            $diarias = (new DateTimeImmutable($r[2]))->diff(new DateTimeImmutable($r[3]))->days;
            $stmt->execute(['EXEMPLO' . ($i + 1), $r[0], $r[1], $r[2], $r[3], $r[4], $r[5], $diarias * $r[6]]);
        }
    }
}
