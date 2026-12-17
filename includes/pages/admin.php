<?php
// Páginas do administrador/recepção.
// Autora: Patricia — projeto de estudo/portfólio.

function paginaLogin(PDO $pdo): void
{
    if (logado()) {
        redirecionar('admin');
    }
    $erro = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValido()) {
            $erro = 'Sessão expirada. Tente novamente.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE usuario = ?");
            $stmt->execute([trim($_POST['usuario'] ?? '')]);
            $usuario = $stmt->fetch();
            if ($usuario && password_verify($_POST['senha'] ?? '', $usuario['senha_hash'])) {
                iniciarSessao();
                session_regenerate_id(true);
                $_SESSION['usuario_id'] = (int) $usuario['id'];
                $_SESSION['usuario_nome'] = $usuario['nome'];
                flash('Bem-vinda(o), ' . $usuario['nome'] . '.');
                redirecionar('admin');
            }
            $erro = 'Usuário ou senha incorretos.';
        }
    }
    cabecalho('Área da recepção');
    ?>
    <h1>Área da recepção</h1>
    <?php if ($erro): ?><div class="aviso erro"><?= e($erro) ?></div><?php endif; ?>
    <form class="caixa" method="post" action="index.php?p=login" style="max-width:440px">
      <?= campoCsrf() ?>
      <label for="usuario">Usuário</label>
      <input id="usuario" name="usuario" autocomplete="username" required>
      <label for="senha">Senha</label>
      <input type="password" id="senha" name="senha" autocomplete="current-password" required>
      <p><button class="botao" type="submit">Entrar</button></p>
      <p class="subtitulo">Acesso de demonstração documentado no README do projeto.</p>
    </form>
    <?php
    rodape();
}

function reservasComDetalhes(PDO $pdo, string $where = '', array $params = []): array
{
    $sql = "SELECT r.*, q.numero, q.tipo, h.nome AS hospede_nome, h.email AS hospede_email, h.telefone AS hospede_telefone
            FROM reservas r
            JOIN quartos q ON q.id = r.quarto_id
            JOIN hospedes h ON h.id = r.hospede_id
            $where ORDER BY r.checkin, q.numero";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function tabelaReservas(array $reservas, bool $acoes): void
{
    if (!$reservas) {
        echo '<div class="caixa">Nenhuma reserva encontrada.</div>';
        return;
    }
    echo '<div class="rolagem"><table><tr><th>Código</th><th>Hóspede</th><th>Quarto</th><th>Período</th><th>Diárias</th><th>Total</th><th>Status</th>';
    if ($acoes) echo '<th>Ações</th>';
    echo '</tr>';
    foreach ($reservas as $r) {
        echo '<tr><td>' . e($r['codigo']) . '</td><td>' . e($r['hospede_nome']) . '<br><small>' . e($r['hospede_email']) . '</small></td>'
            . '<td>' . e($r['numero']) . ' · ' . e($r['tipo']) . '</td>'
            . '<td>' . e(dataBr($r['checkin'])) . ' a ' . e(dataBr($r['checkout'])) . '</td>'
            . '<td>' . diariasEntre($r['checkin'], $r['checkout']) . '</td>'
            . '<td>' . dinheiro((float) $r['total']) . '</td>'
            . '<td><span class="selo ' . e($r['status']) . '">' . e(statusReserva($r['status'])) . '</span></td>';
        if ($acoes) {
            echo '<td class="acoes">';
            $botoes = [];
            if ($r['status'] === 'pendente')   $botoes[] = ['confirmar', 'Confirmar'];
            if ($r['status'] === 'confirmada') $botoes[] = ['checkin', 'Check-in'];
            if ($r['status'] === 'hospedado')  $botoes[] = ['checkout', 'Check-out'];
            if (in_array($r['status'], ['pendente', 'confirmada'], true)) $botoes[] = ['cancelar', 'Cancelar'];
            foreach ($botoes as [$acao, $rotulo]) {
                echo '<form method="post" action="index.php?p=admin-reservas">' . campoCsrf()
                    . '<input type="hidden" name="id" value="' . (int) $r['id'] . '">'
                    . '<input type="hidden" name="acao" value="' . e($acao) . '">'
                    . '<button class="botao pequeno' . ($acao === 'cancelar' ? ' perigo' : '') . '" type="submit">' . e($rotulo) . '</button></form> ';
            }
            echo '</td>';
        }
        echo '</tr>';
    }
    echo '</table></div>';
}

function paginaDashboard(PDO $pdo): void
{
    exigirLogin();
    $hoje = date('Y-m-d');
    $totalQuartos = (int) $pdo->query("SELECT COUNT(*) FROM quartos")->fetchColumn();
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT quarto_id) FROM reservas WHERE status = 'hospedado' AND checkin <= ? AND checkout > ?");
    $stmt->execute([$hoje, $hoje]);
    $ocupados = (int) $stmt->fetchColumn();
    $ocupacao = $totalQuartos > 0 ? round($ocupados / $totalQuartos * 100) : 0;

    $chegadas = reservasComDetalhes($pdo, "WHERE r.checkin = ? AND r.status IN ('pendente','confirmada')", [$hoje]);
    $saidas = reservasComDetalhes($pdo, "WHERE r.checkout = ? AND r.status = 'hospedado'", [$hoje]);
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM reservas
                           WHERE status IN ('confirmada','hospedado','finalizada')
                             AND strftime('%Y-%m', checkin) = strftime('%Y-%m', 'now')");
    $stmt->execute();
    $receitaMes = (float) $stmt->fetchColumn();
    $pendentes = reservasComDetalhes($pdo, "WHERE r.status = 'pendente'");

    cabecalho('Painel da recepção');
    ?>
    <h1>Painel da recepção</h1>
    <p class="subtitulo">Resumo de hoje, <?= e(dataBr($hoje)) ?>.</p>
    <div class="indicadores">
      <div class="indicador"><div class="valor"><?= $ocupacao ?>%</div><div class="rotulo">Ocupação de hoje (<?= $ocupados ?> de <?= $totalQuartos ?> quartos)</div></div>
      <div class="indicador"><div class="valor"><?= count($chegadas) ?></div><div class="rotulo">Chegadas de hoje</div></div>
      <div class="indicador"><div class="valor"><?= count($saidas) ?></div><div class="rotulo">Saídas de hoje</div></div>
      <div class="indicador"><div class="valor"><?= dinheiro($receitaMes) ?></div><div class="rotulo">Receita de reservas do mês</div></div>
    </div>
    <h2>Chegadas de hoje</h2>
    <?php tabelaReservas($chegadas, true); ?>
    <h2>Saídas de hoje</h2>
    <?php tabelaReservas($saidas, true); ?>
    <h2>Reservas pendentes de confirmação</h2>
    <?php tabelaReservas($pendentes, true); ?>
    <div class="caixa">
      <h2 style="margin-top:0">Dados de exemplo</h2>
      <p>O sistema nasce com quartos, hóspedes e reservas fictícios para demonstração. Você pode removê-los quando quiser.</p>
      <form method="post" action="index.php?p=admin" onsubmit="return confirm('Remover todos os dados de exemplo?')">
        <?= campoCsrf() ?>
        <input type="hidden" name="acao" value="remover-exemplos">
        <button class="botao perigo" type="submit">Remover dados de exemplo</button>
      </form>
    </div>
    <?php
    rodape();
}

function acaoDashboard(PDO $pdo): void
{
    exigirLogin();
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrfValido() && ($_POST['acao'] ?? '') === 'remover-exemplos') {
        $pdo->exec("DELETE FROM reservas WHERE exemplo = 1");
        $pdo->exec("DELETE FROM hospedes WHERE exemplo = 1");
        $pdo->exec("DELETE FROM quartos WHERE exemplo = 1");
        flash('Dados de exemplo removidos.');
    }
    redirecionar('admin');
}

function paginaAdminReservas(PDO $pdo): void
{
    exigirLogin();
    $erro = null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValido()) {
            $erro = 'Sessão expirada. Tente novamente.';
        } elseif (($_POST['acao'] ?? '') === 'criar') {
            $quartoId = (int) ($_POST['quarto'] ?? 0);
            $checkin = $_POST['checkin'] ?? '';
            $checkout = $_POST['checkout'] ?? '';
            $nome = trim($_POST['nome'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $stmt = $pdo->prepare("SELECT * FROM quartos WHERE id = ?");
            $stmt->execute([$quartoId]);
            $quarto = $stmt->fetch();
            if (!$quarto || $nome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $erro = 'Preencha quarto, nome e e-mail válido do hóspede.';
            } elseif (($erroDatas = validarDatas($checkin, $checkout)) !== null) {
                $erro = $erroDatas;
            } elseif (quartoTemConflito($pdo, $quartoId, $checkin, $checkout)) {
                $erro = 'Conflito: este quarto já tem reserva nesse período.';
            } else {
                $stmt = $pdo->prepare("INSERT INTO hospedes (nome, email, telefone) VALUES (?, ?, ?)");
                $stmt->execute([$nome, $email, trim($_POST['telefone'] ?? '')]);
                $total = diariasEntre($checkin, $checkout) * (float) $quarto['diaria'];
                $stmt = $pdo->prepare("INSERT INTO reservas (codigo, quarto_id, hospede_id, checkin, checkout, hospedes_qtd, status, total)
                                       VALUES (?, ?, ?, ?, ?, ?, 'confirmada', ?)");
                $stmt->execute([gerarCodigoReserva($pdo), $quartoId, (int) $pdo->lastInsertId(), $checkin, $checkout,
                                max(1, (int) ($_POST['hospedes'] ?? 1)), $total]);
                flash('Reserva manual criada e confirmada.');
                redirecionar('admin-reservas');
            }
        } else {
            $id = (int) ($_POST['id'] ?? 0);
            $transicoes = [
                'confirmar' => ['pendente', 'confirmada'],
                'checkin'   => ['confirmada', 'hospedado'],
                'checkout'  => ['hospedado', 'finalizada'],
                'cancelar'  => [null, 'cancelada'],
            ];
            $acao = $_POST['acao'] ?? '';
            if (isset($transicoes[$acao])) {
                [$de, $para] = $transicoes[$acao];
                if ($de === null) {
                    $stmt = $pdo->prepare("UPDATE reservas SET status = ? WHERE id = ? AND status IN ('pendente','confirmada')");
                    $stmt->execute([$para, $id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE reservas SET status = ? WHERE id = ? AND status = ?");
                    $stmt->execute([$para, $id, $de]);
                }
                // Atualiza o status do quarto conforme check-in/check-out.
                if ($acao === 'checkin' || $acao === 'checkout') {
                    $stmt = $pdo->prepare("UPDATE quartos SET status = ? WHERE id = (SELECT quarto_id FROM reservas WHERE id = ?)");
                    $stmt->execute([$acao === 'checkin' ? 'ocupado' : 'limpeza', $id]);
                }
                flash('Reserva atualizada.');
                redirecionar('admin-reservas');
            }
        }
    }

    $filtro = $_GET['status'] ?? '';
    $reservas = $filtro !== ''
        ? reservasComDetalhes($pdo, "WHERE r.status = ?", [$filtro])
        : reservasComDetalhes($pdo);
    $quartos = $pdo->query("SELECT * FROM quartos ORDER BY numero")->fetchAll();

    cabecalho('Reservas');
    ?>
    <h1>Reservas</h1>
    <?php if ($erro): ?><div class="aviso erro"><?= e($erro) ?></div><?php endif; ?>
    <form method="get" action="index.php" style="font-family:Arial,sans-serif">
      <input type="hidden" name="p" value="admin-reservas">
      <label for="status">Filtrar por status</label>
      <select id="status" name="status" style="max-width:260px">
        <option value="">Todas</option>
        <?php foreach (['pendente','confirmada','hospedado','finalizada','cancelada'] as $s): ?>
          <option value="<?= e($s) ?>" <?= $filtro === $s ? 'selected' : '' ?>><?= e(statusReserva($s)) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="botao pequeno" type="submit">Filtrar</button>
    </form>
    <?php tabelaReservas($reservas, true); ?>

    <h2>Nova reserva manual</h2>
    <form class="caixa" method="post" action="index.php?p=admin-reservas">
      <?= campoCsrf() ?>
      <input type="hidden" name="acao" value="criar">
      <div class="linha">
        <div><label for="quarto">Quarto</label>
          <select id="quarto" name="quarto" required>
            <?php foreach ($quartos as $q): ?>
              <option value="<?= (int) $q['id'] ?>"><?= e($q['numero']) ?> · <?= e($q['tipo']) ?> — <?= dinheiro((float) $q['diaria']) ?>/diária</option>
            <?php endforeach; ?>
          </select></div>
        <div><label for="nome">Nome do hóspede</label><input id="nome" name="nome" required></div>
        <div><label for="email">E-mail</label><input type="email" id="email" name="email" required></div>
        <div><label for="telefone">Telefone</label><input id="telefone" name="telefone"></div>
      </div>
      <div class="linha">
        <div><label for="checkin">Check-in</label><input type="date" id="checkin" name="checkin" required></div>
        <div><label for="checkout">Check-out</label><input type="date" id="checkout" name="checkout" required></div>
        <div><label for="hospedes">Hóspedes</label><input type="number" id="hospedes" name="hospedes" min="1" value="2"></div>
      </div>
      <p><button class="botao" type="submit">Criar reserva confirmada</button></p>
    </form>
    <?php
    rodape();
}

function paginaAdminQuartos(PDO $pdo): void
{
    exigirLogin();
    $erro = null;
    $editando = null;
    if (isset($_GET['editar'])) {
        $stmt = $pdo->prepare("SELECT * FROM quartos WHERE id = ?");
        $stmt->execute([(int) $_GET['editar']]);
        $editando = $stmt->fetch() ?: null;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValido()) {
            $erro = 'Sessão expirada. Tente novamente.';
        } elseif (($_POST['acao'] ?? '') === 'excluir') {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM reservas WHERE quarto_id = ? AND status IN ('pendente','confirmada','hospedado')");
            $stmt->execute([(int) $_POST['id']]);
            if ((int) $stmt->fetchColumn() > 0) {
                $erro = 'Este quarto tem reservas ativas e não pode ser excluído.';
            } else {
                $stmt = $pdo->prepare("DELETE FROM quartos WHERE id = ?");
                $stmt->execute([(int) $_POST['id']]);
                flash('Quarto excluído.');
                redirecionar('admin-quartos');
            }
        } else {
            $dados = [
                trim($_POST['numero'] ?? ''), trim($_POST['tipo'] ?? ''),
                max(1, (int) ($_POST['capacidade'] ?? 2)),
                (float) str_replace(',', '.', $_POST['diaria'] ?? '0'),
                in_array($_POST['status'] ?? '', ['livre','ocupado','limpeza','manutencao'], true) ? $_POST['status'] : 'livre',
                trim($_POST['descricao'] ?? ''),
            ];
            if ($dados[0] === '' || $dados[1] === '' || $dados[3] <= 0) {
                $erro = 'Informe número, tipo e uma diária maior que zero.';
            } else {
                try {
                    if (($_POST['acao'] ?? '') === 'editar') {
                        $stmt = $pdo->prepare("UPDATE quartos SET numero=?, tipo=?, capacidade=?, diaria=?, status=?, descricao=? WHERE id=?");
                        $stmt->execute([...$dados, (int) $_POST['id']]);
                        flash('Quarto atualizado.');
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO quartos (numero, tipo, capacidade, diaria, status, descricao) VALUES (?, ?, ?, ?, ?, ?)");
                        $stmt->execute($dados);
                        flash('Quarto cadastrado.');
                    }
                    redirecionar('admin-quartos');
                } catch (PDOException $ex) {
                    $erro = 'Já existe um quarto com esse número.';
                }
            }
        }
    }

    $quartos = $pdo->query("SELECT * FROM quartos ORDER BY numero")->fetchAll();
    $v = $editando ?? ['numero'=>'','tipo'=>'','capacidade'=>2,'diaria'=>'','status'=>'livre','descricao'=>''];

    cabecalho('Gerenciar quartos');
    ?>
    <h1>Quartos</h1>
    <?php if ($erro): ?><div class="aviso erro"><?= e($erro) ?></div><?php endif; ?>
    <div class="rolagem"><table>
      <tr><th>Número</th><th>Tipo</th><th>Capacidade</th><th>Diária</th><th>Status</th><th>Ações</th></tr>
      <?php foreach ($quartos as $q): ?>
      <tr>
        <td><?= e($q['numero']) ?></td><td><?= e($q['tipo']) ?></td><td><?= (int) $q['capacidade'] ?></td>
        <td><?= dinheiro((float) $q['diaria']) ?></td>
        <td><span class="selo <?= e($q['status']) ?>"><?= e(statusQuarto($q['status'])) ?></span></td>
        <td class="acoes">
          <a class="botao pequeno secundario" href="index.php?p=admin-quartos&editar=<?= (int) $q['id'] ?>">Editar</a>
          <form method="post" action="index.php?p=admin-quartos" onsubmit="return confirm('Excluir este quarto?')">
            <?= campoCsrf() ?><input type="hidden" name="acao" value="excluir">
            <input type="hidden" name="id" value="<?= (int) $q['id'] ?>">
            <button class="botao pequeno perigo" type="submit">Excluir</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </table></div>

    <h2><?= $editando ? 'Editar quarto ' . e($editando['numero']) : 'Novo quarto' ?></h2>
    <form class="caixa" method="post" action="index.php?p=admin-quartos">
      <?= campoCsrf() ?>
      <input type="hidden" name="acao" value="<?= $editando ? 'editar' : 'criar' ?>">
      <?php if ($editando): ?><input type="hidden" name="id" value="<?= (int) $editando['id'] ?>"><?php endif; ?>
      <div class="linha">
        <div><label for="numero">Número</label><input id="numero" name="numero" value="<?= e($v['numero']) ?>" required></div>
        <div><label for="tipo">Tipo</label><input id="tipo" name="tipo" value="<?= e($v['tipo']) ?>" placeholder="Ex.: Queen com Varanda" required></div>
        <div><label for="capacidade">Capacidade</label><input type="number" id="capacidade" name="capacidade" min="1" value="<?= (int) $v['capacidade'] ?>"></div>
        <div><label for="diaria">Diária (R$)</label><input id="diaria" name="diaria" value="<?= e($v['diaria']) ?>" placeholder="260,00" required></div>
        <div><label for="status">Status</label>
          <select id="status" name="status">
            <?php foreach (['livre','ocupado','limpeza','manutencao'] as $s): ?>
              <option value="<?= e($s) ?>" <?= $v['status'] === $s ? 'selected' : '' ?>><?= e(statusQuarto($s)) ?></option>
            <?php endforeach; ?>
          </select></div>
      </div>
      <label for="descricao">Descrição</label>
      <textarea id="descricao" name="descricao" rows="3"><?= e($v['descricao']) ?></textarea>
      <p><button class="botao" type="submit"><?= $editando ? 'Salvar alterações' : 'Cadastrar quarto' ?></button>
      <?php if ($editando): ?><a class="botao secundario" href="index.php?p=admin-quartos">Cancelar edição</a><?php endif; ?></p>
    </form>
    <?php
    rodape();
}

function paginaAdminHospedes(PDO $pdo): void
{
    exigirLogin();
    $busca = trim($_GET['busca'] ?? '');
    if ($busca !== '') {
        $stmt = $pdo->prepare("SELECT h.*, COUNT(r.id) AS reservas FROM hospedes h
                               LEFT JOIN reservas r ON r.hospede_id = h.id
                               WHERE h.nome LIKE ? OR h.email LIKE ?
                               GROUP BY h.id ORDER BY h.nome");
        $stmt->execute(['%' . $busca . '%', '%' . $busca . '%']);
    } else {
        $stmt = $pdo->query("SELECT h.*, COUNT(r.id) AS reservas FROM hospedes h
                             LEFT JOIN reservas r ON r.hospede_id = h.id
                             GROUP BY h.id ORDER BY h.nome");
    }
    $hospedes = $stmt->fetchAll();

    cabecalho('Hóspedes');
    ?>
    <h1>Hóspedes</h1>
    <form method="get" action="index.php" style="font-family:Arial,sans-serif">
      <input type="hidden" name="p" value="admin-hospedes">
      <label for="busca">Buscar por nome ou e-mail</label>
      <input id="busca" name="busca" value="<?= e($busca) ?>" style="max-width:340px">
      <button class="botao pequeno" type="submit">Buscar</button>
    </form>
    <div class="rolagem"><table>
      <tr><th>Nome</th><th>E-mail</th><th>Telefone</th><th>Reservas</th></tr>
      <?php foreach ($hospedes as $h): ?>
      <tr><td><?= e($h['nome']) ?></td><td><?= e($h['email']) ?></td><td><?= e($h['telefone']) ?></td><td><?= (int) $h['reservas'] ?></td></tr>
      <?php endforeach; ?>
    </table></div>
    <?php
    rodape();
}

function paginaAdminMapa(PDO $pdo): void
{
    exigirLogin();
    $inicio = new DateTimeImmutable('today');
    $dias = [];
    for ($i = 0; $i < 14; $i++) {
        $dias[] = $inicio->modify("+$i days");
    }
    $quartos = $pdo->query("SELECT * FROM quartos ORDER BY numero")->fetchAll();
    $reservas = reservasComDetalhes($pdo, "WHERE r.status IN ('pendente','confirmada','hospedado') AND r.checkout > ? AND r.checkin < ?",
        [$inicio->format('Y-m-d'), $inicio->modify('+14 days')->format('Y-m-d')]);

    cabecalho('Mapa de quartos');
    ?>
    <h1>Mapa de quartos — próximos 14 dias</h1>
    <p class="subtitulo">
      <span class="selo hospedado">Hospedado</span>
      <span class="selo confirmada">Reservado</span>
      <span class="selo pendente">Pendente</span>
      Branco = livre
    </p>
    <div class="rolagem"><table class="mapa">
      <tr><th>Quarto</th>
      <?php foreach ($dias as $dia): ?><th><?= e($dia->format('d/m')) ?></th><?php endforeach; ?>
      </tr>
      <?php foreach ($quartos as $q): ?>
      <tr><td><strong><?= e($q['numero']) ?></strong><br><small><?= e($q['tipo']) ?></small></td>
        <?php foreach ($dias as $dia):
            $data = $dia->format('Y-m-d');
            $classe = 'livre'; $texto = '';
            foreach ($reservas as $r) {
                if ((int) $r['quarto_id'] === (int) $q['id'] && $r['checkin'] <= $data && $r['checkout'] > $data) {
                    $classe = $r['status'] === 'hospedado' ? 'ocupado' : ($r['status'] === 'pendente' ? 'pendente' : 'reservado');
                    $texto = $r['codigo'];
                    break;
                }
            }
        ?><td class="<?= e($classe) ?>" title="<?= e($texto) ?>"><?= $texto ? '●' : '' ?></td><?php endforeach; ?>
      </tr>
      <?php endforeach; ?>
    </table></div>
    <?php
    rodape();
}
