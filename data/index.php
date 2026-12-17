<?php
// Impede listagem/acesso direto à pasta do banco de dados.
http_response_code(403);
echo 'Acesso negado.';
