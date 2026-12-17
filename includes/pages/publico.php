<?php
// Páginas públicas: área do hóspede.
// Autora: Patricia — projeto de estudo/portfólio.

function paginaInicial(PDO $pdo): void
{
    cabecalho('Bem-vindo');
    ?>
    <section class="hero">
      <h1>Hotel Horizonte</h1>
      <p>Conforto, café da manhã incluso e recepção 24 horas. Reserve seu quarto em poucos minutos.</p>
      <a class="botao" href="index.php?p=quartos">Ver quartos e reservar</a>
    </section>
    <h2>Nossos quartos</h2>
    <?php listarCartoesQuartos($pdo, null, null, 0); ?>
    <?php
    rodape();
}

function listarCartoesQuartos(PDO $pdo, ?string $checkin, ?string $checkout, int $hospedes): void
{
    $quartos = $pdo->query("SELECT * FROM quartos WHERE status <> 'manutencao' ORDER BY numero")->fetchAll();
    $mostrados = 0;
    echo '<div class="grade">';
    foreach ($quartos as $q) {
        if ($hospedes > 0 && (int) $q['capacidade'] < $hospedes) {
            continue;
        }
        if ($checkin && $checkout && quartoTemConflito($pdo, (int) $q['id'], $checkin, $checkout)) {
            continue;
        }
        $mostrados++;
        $link = 'index.php?p=reservar&quarto=' . (int) $q['id'];
        if ($checkin && $checkout) {
            $link .= '&checkin=' . urlencode($checkin) . '&checkout=' . urlencode($checkout) . '&hospedes=' . $hospedes;
        }
        ?>
        <article class="cartao">
          <h3>Quarto <?= e($q['numero']) ?> · <?= e($q['tipo']) ?></h3>
          <p><?= e($q['descricao']) ?></p>
          <p>Capacidade: <?= (int) $q['capacidade'] ?> pessoa(s)</p>
          <p class="diaria"><?= dinheiro((float) $q['diaria']) ?> <small>/ diária</small></p>
          <?php if ($checkin && $checkout): ?>
            <p>Total do período: <strong><?= dinheiro(diariasEntre($checkin, $checkout) * (float) $q['diaria']) ?></strong>
               (<?= diariasEntre($checkin, $checkout) ?> diária(s))</p>
          <?php endif; ?>
          <a class="botao" href="<?= e($link) ?>">Reservar</a>
        </article>
        <?php
    }
    echo '</div>';
    if ($mostrados === 0) {
        echo '<div class="caixa">Nenhum quarto livre para esse período e número de hóspedes. Tente outras datas.</div>';
    }
}

function paginaQuartos(PDO $pdo): void
{
    $checkin = $_GET['checkin'] ?? '';
    $checkout = $_GET['checkout'] ?? '';
    $hospedes = max(0, (int) ($_GET['hospedes'] ?? 0));
    $buscou = $checkin !== '' && $checkout !== '';
    $erro = $buscou ? validarDatas($checkin, $checkout) : null;

    cabecalho('Quartos');
    ?>
    <h1>Quartos</h1>
    <p class="subtitulo">Escolha as datas para ver só os quartos livres no período.</p>
    <?php if ($erro): ?><div class="aviso erro"><?= e($erro) ?></div><?php endif; ?>
    <form class="caixa" method="get" action="index.php">
      <input type="hidden" name="p" value="quartos">
      <div class="linha">
        <div><label for="checkin">Check-in</label>
          <input type="date" id="checkin" name="checkin" value="<?= e($checkin) ?>" required></div>
        <div><label for="checkout">Check-out</label>
          <input type="date" id="checkout" name="checkout" value="<?= e($checkout) ?>" required></div>
        <div><label for="hospedes">Hóspedes</label>
          <input type="number" id="hospedes" name="hospedes" min="1" max="10" value="<?= $hospedes ?: 2 ?>"></div>
      </div>
      <p><button class="botao" type="submit">Buscar disponibilidade</button></p>
    </form>
    <?php
    if ($buscou && !$erro) {
        echo '<h2>Quartos livres de ' . e(dataBr($checkin)) . ' a ' . e(dataBr($checkout)) . '</h2>';
        listarCartoesQuartos($pdo, $checkin, $checkout, $hospedes);
    } else {
        echo '<h2>Todos os quartos</h2>';
        listarCartoesQuartos($pdo, null, null, 0);
    }
    rodape();
}

function paginaReservar(PDO $pdo): void
{
    $quartoId = (int) ($_REQUEST['quarto'] ?? 0);
    $stmt = $pdo->prepare("SELECT * FROM quartos WHERE id = ?");
    $stmt->execute([$quartoId]);
    $quarto = $stmt->fetch();
    if (!$quarto) {
        flash('Quarto não encontrado.', 'erro');
        redirecionar('quartos');
    }

    $erro = null;
    $valores = [
        'nome' => $_POST['nome'] ?? '', 'email' => $_POST['email'] ?? '',
        'telefone' => $_POST['telefone'] ?? '',
        'checkin' => $_REQUEST['checkin'] ?? '', 'checkout' => $_REQUEST['checkout'] ?? '',
        'hospedes' => (int) ($_REQUEST['hospedes'] ?? 2),
    ];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValido()) {
            $erro = 'Sessão expirada. Tente novamente.';
        } elseif (trim($valores['nome']) === '' || !filter_var($valores['email'], FILTER_VALIDATE_EMAIL)) {
            $erro = 'Informe seu nome e um e-mail válido.';
        } elseif (($erroDatas = validarDatas($valores['checkin'], $valores['checkout'])) !== null) {
            $erro = $erroDatas;
        } elseif ($valores['hospedes'] < 1 || $valores['hospedes'] > (int) $quarto['capacidade']) {
            $erro = 'Este quarto acomoda até ' . (int) $quarto['capacidade'] . ' pessoa(s).';
        } elseif ($quarto['status'] === 'manutencao') {
            $erro = 'Este quarto está em manutenção e não pode ser reservado.';
        } elseif (quartoTemConflito($pdo, $quartoId, $valores['checkin'], $valores['checkout'])) {
            $erro = 'Este quarto já está reservado nesse período. Escolha outras datas ou outro quarto.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO hospedes (nome, email, telefone) VALUES (?, ?, ?)");
            $stmt->execute([trim($valores['nome']), trim($valores['email']), trim($valores['telefone'])]);
            $hospedeId = (int) $pdo->lastInsertId();
            $total = diariasEntre($valores['checkin'], $valores['checkout']) * (float) $quarto['diaria'];
            $codigo = gerarCodigoReserva($pdo);
            $stmt = $pdo->prepare("INSERT INTO reservas (codigo, quarto_id, hospede_id, checkin, checkout, hospedes_qtd, status, total)
                                   VALUES (?, ?, ?, ?, ?, ?, 'pendente', ?)");
            $stmt->execute([$codigo, $quartoId, $hospedeId, $valores['checkin'], $valores['checkout'], $valores['hospedes'], $total]);

            cabecalho('Reserva recebida');
            ?>
            <div class="caixa" style="text-align:center">
              <h1>Reserva recebida!</h1>
              <p>Quarto <?= e($quarto['numero']) ?> (<?= e($quarto['tipo']) ?>), de <?= e(dataBr($valores['checkin'])) ?>
                 a <?= e(dataBr($valores['checkout'])) ?> — <?= diariasEntre($valores['checkin'], $valores['checkout']) ?> diária(s).</p>
              <p>Total: <strong><?= dinheiro($total) ?></strong></p>
              <p>Seu código de reserva é:</p>
              <p class="codigo"><?= e($codigo) ?></p>
              <p>Guarde este código. Com ele e seu e-mail você consulta ou cancela a reserva.
                 A recepção confirmará sua reserva em breve.</p>
              <a class="botao" href="index.php?p=consulta">Consultar minha reserva</a>
            </div>
            <?php
            rodape();
            return;
        }
    }

    cabecalho('Reservar');
    ?>
    <h1>Reservar quarto <?= e($quarto['numero']) ?> · <?= e($quarto['tipo']) ?></h1>
    <p class="subtitulo"><?= e($quarto['descricao']) ?> Capacidade: <?= (int) $quarto['capacidade'] ?> pessoa(s) ·
       Diária: <?= dinheiro((float) $quarto['diaria']) ?></p>
    <?php if ($erro): ?><div class="aviso erro"><?= e($erro) ?></div><?php endif; ?>
    <form class="caixa" method="post" action="index.php?p=reservar">
      <?= campoCsrf() ?>
      <input type="hidden" name="quarto" value="<?= $quartoId ?>">
      <div class="linha">
        <div><label for="nome">Nome completo</label>
          <input id="nome" name="nome" value="<?= e($valores['nome']) ?>" required></div>
        <div><label for="email">E-mail</label>
          <input type="email" id="email" name="email" value="<?= e($valores['email']) ?>" required></div>
        <div><label for="telefone">Telefone / WhatsApp</label>
          <input id="telefone" name="telefone" value="<?= e($valores['telefone']) ?>"></div>
      </div>
      <div class="linha">
        <div><label for="checkin">Check-in</label>
          <input type="date" id="checkin" name="checkin" value="<?= e($valores['checkin']) ?>" required></div>
        <div><label for="checkout">Check-out</label>
          <input type="date" id="checkout" name="checkout" value="<?= e($valores['checkout']) ?>" required></div>
        <div><label for="hospedes">Hóspedes</label>
          <input type="number" id="hospedes" name="hospedes" min="1" max="<?= (int) $quarto['capacidade'] ?>" value="<?= (int) $valores['hospedes'] ?>"></div>
      </div>
      <p><button class="botao" type="submit">Confirmar solicitação de reserva</button></p>
    </form>
    <?php
    rodape();
}

function paginaConsulta(PDO $pdo): void
{
    $reserva = null;
    $erro = null;
    $codigo = trim($_REQUEST['codigo'] ?? '');
    $email = trim($_REQUEST['email'] ?? '');

    if ($codigo !== '' && $email !== '') {
        $stmt = $pdo->prepare("SELECT r.*, q.numero, q.tipo, h.nome, h.email
                               FROM reservas r
                               JOIN quartos q ON q.id = r.quarto_id
                               JOIN hospedes h ON h.id = r.hospede_id
                               WHERE r.codigo = ? AND h.email = ?");
        $stmt->execute([$codigo, $email]);
        $reserva = $stmt->fetch() ?: null;
        if (!$reserva) {
            $erro = 'Reserva não encontrada. Confira o código e o e-mail.';
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'cancelar' && $reserva) {
        if (!csrfValido()) {
            $erro = 'Sessão expirada. Tente novamente.';
        } elseif (in_array($reserva['status'], ['pendente', 'confirmada'], true)) {
            $stmt = $pdo->prepare("UPDATE reservas SET status = 'cancelada' WHERE id = ?");
            $stmt->execute([(int) $reserva['id']]);
            flash('Reserva ' . $reserva['codigo'] . ' cancelada.');
            redirecionar('consulta');
        } else {
            $erro = 'Esta reserva não pode mais ser cancelada por aqui. Fale com a recepção.';
        }
    }

    cabecalho('Minha reserva');
    ?>
    <h1>Minha reserva</h1>
    <p class="subtitulo">Informe o código da reserva e o e-mail usado na solicitação.</p>
    <?php if ($erro): ?><div class="aviso erro"><?= e($erro) ?></div><?php endif; ?>
    <form class="caixa" method="get" action="index.php">
      <input type="hidden" name="p" value="consulta">
      <div class="linha">
        <div><label for="codigo">Código da reserva</label>
          <input id="codigo" name="codigo" value="<?= e($codigo) ?>" required></div>
        <div><label for="email">E-mail</label>
          <input type="email" id="email" name="email" value="<?= e($email) ?>" required></div>
      </div>
      <p><button class="botao" type="submit">Consultar</button></p>
    </form>
    <?php if ($reserva): ?>
      <div class="caixa">
        <h2>Reserva <?= e($reserva['codigo']) ?>
          <span class="selo <?= e($reserva['status']) ?>"><?= e(statusReserva($reserva['status'])) ?></span></h2>
        <p>Hóspede: <?= e($reserva['nome']) ?><br>
           Quarto <?= e($reserva['numero']) ?> (<?= e($reserva['tipo']) ?>) ·
           <?= e(dataBr($reserva['checkin'])) ?> a <?= e(dataBr($reserva['checkout'])) ?> ·
           <?= diariasEntre($reserva['checkin'], $reserva['checkout']) ?> diária(s) ·
           <?= (int) $reserva['hospedes_qtd'] ?> hóspede(s)</p>
        <p>Total: <strong><?= dinheiro((float) $reserva['total']) ?></strong></p>
        <?php if (in_array($reserva['status'], ['pendente', 'confirmada'], true)): ?>
          <form method="post" action="index.php?p=consulta" onsubmit="return confirm('Cancelar esta reserva?')">
            <?= campoCsrf() ?>
            <input type="hidden" name="acao" value="cancelar">
            <input type="hidden" name="codigo" value="<?= e($reserva['codigo']) ?>">
            <input type="hidden" name="email" value="<?= e($reserva['email']) ?>">
            <button class="botao perigo" type="submit">Cancelar reserva</button>
          </form>
        <?php endif; ?>
      </div>
    <?php endif; ?>
    <?php
    rodape();
}
