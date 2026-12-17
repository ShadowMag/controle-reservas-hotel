<?php
// Hotel Horizonte — sistema de gestão de reservas (projeto de estudo/portfólio).
// Autora: Patricia. PHP + SQLite, sem frameworks.

require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/pages/publico.php';
require __DIR__ . '/includes/pages/admin.php';

iniciarSessao();
$pdo = db();
$pagina = $_GET['p'] ?? 'inicio';

switch ($pagina) {
    case 'inicio':         paginaInicial($pdo); break;
    case 'quartos':        paginaQuartos($pdo); break;
    case 'reservar':       paginaReservar($pdo); break;
    case 'consulta':       paginaConsulta($pdo); break;
    case 'login':          paginaLogin($pdo); break;
    case 'logout':
        iniciarSessao();
        session_destroy();
        header('Location: index.php');
        break;
    case 'admin':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            acaoDashboard($pdo);
        } else {
            paginaDashboard($pdo);
        }
        break;
    case 'admin-reservas': paginaAdminReservas($pdo); break;
    case 'admin-quartos':  paginaAdminQuartos($pdo); break;
    case 'admin-hospedes': paginaAdminHospedes($pdo); break;
    case 'admin-mapa':     paginaAdminMapa($pdo); break;
    default:
        http_response_code(404);
        cabecalho('Página não encontrada');
        echo '<h1>Página não encontrada</h1><p><a href="index.php">Voltar ao início</a></p>';
        rodape();
}
