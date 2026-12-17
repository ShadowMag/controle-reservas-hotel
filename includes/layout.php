<?php
// Layout geral (cabeçalho, menu e rodapé).
// Autora: Patricia — projeto de estudo/portfólio.

function cabecalho(string $titulo): void
{
    $flash = pegarFlash();
    ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo) ?> · Hotel Horizonte</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="faixa-estudo">Projeto de estudo/portfólio — hotel fictício, dados de exemplo.</div>
<header class="topo">
  <a class="logo" href="index.php">Hotel <span>Horizonte</span></a>
  <nav>
    <a href="index.php?p=quartos">Quartos</a>
    <a href="index.php?p=consulta">Minha reserva</a>
    <?php if (logado()): ?>
      <a href="index.php?p=admin">Painel</a>
      <a href="index.php?p=admin-reservas">Reservas</a>
      <a href="index.php?p=admin-quartos">Gerenciar quartos</a>
      <a href="index.php?p=admin-hospedes">Hóspedes</a>
      <a href="index.php?p=admin-mapa">Mapa de quartos</a>
      <a href="index.php?p=logout">Sair</a>
    <?php else: ?>
      <a href="index.php?p=login">Área da recepção</a>
    <?php endif; ?>
  </nav>
</header>
<main class="conteudo">
<?php if ($flash): ?>
  <div class="aviso <?= e($flash['tipo']) ?>"><?= e($flash['mensagem']) ?></div>
<?php endif; ?>
<?php
}

function rodape(): void
{
    ?>
</main>
<footer class="rodape">
  Hotel Horizonte — sistema de gestão de reservas · Projeto de estudo/portfólio de Patricia · Dados fictícios
</footer>
</body>
</html>
<?php
}
