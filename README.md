# Hotel Horizonte — Sistema de Gestão de Reservas

Sistema completo de gestão de reservas de hotel, com área pública do hóspede e
painel da recepção/administrador no mesmo sistema.

> **Projeto de estudo/portfólio.** O Hotel Horizonte é fictício e todos os dados
> (quartos, hóspedes e reservas) são de exemplo, criados automaticamente na
> primeira execução e removíveis pelo painel.

Autora: **Patricia** — profissional de TI e gerente de hotel.

## Tecnologias

- **PHP** puro, sem frameworks
- **SQLite** (banco criado automaticamente, sem precisar instalar MySQL)
- HTML e CSS próprios, sem CDN — funciona offline

## Como rodar

Pré-requisito: PHP 8 ou superior com a extensão `pdo_sqlite` habilitada
(geralmente já vem ativa).

```bash
cd sistema-de-gestao-de-reservas-hotel
php -S localhost:8000
```

Depois abra no navegador: <http://localhost:8000>

Na primeira execução o banco `data/hotel.db` é criado com quartos, hóspedes e
reservas de exemplo em datas relativas a hoje, para o painel já nascer vivo.

## Acesso de demonstração (recepção)

- **Usuário:** `recepcao`
- **Senha:** `demo123`

A senha é guardada apenas como hash (`password_hash`) no banco de dados —
nunca em texto puro no código.

## Funcionalidades

### Área do hóspede (pública)

- Lista de quartos com tipo, capacidade, diária e descrição
- Busca por datas e número de hóspedes, mostrando só quartos livres no período,
  com o total do período calculado
- Formulário de reserva (nome, e-mail, telefone, datas, hóspedes) gerando um
  **código de reserva**
- Consulta e cancelamento da reserva pelo código + e-mail

### Área do administrador / recepção

- Login com sessão protegida (cookie `httponly`, proteção CSRF nos formulários)
- **Dashboard:** ocupação de hoje, chegadas e saídas do dia, receita do mês e
  reservas pendentes de confirmação
- **Quartos:** cadastrar, editar e excluir (número, tipo, capacidade, diária,
  status livre/ocupado/limpeza/manutenção, descrição)
- **Hóspedes:** lista com busca por nome/e-mail e quantidade de reservas
- **Reservas:** confirmar, fazer check-in, check-out, cancelar e criar reserva
  manual, com filtro por status
- **Mapa de quartos:** ocupação dos próximos 14 dias, quarto a quarto

### Regra de negócio central

O sistema **impede reserva duplicada** do mesmo quarto em datas que se cruzam,
considerando reservas pendentes, confirmadas e hospedadas. O check-out no
mesmo dia do próximo check-in é permitido. O total é calculado
automaticamente: **número de diárias × diária do quarto**.

Status de reserva: `pendente` → `confirmada` → `hospedado` → `finalizada`
(ou `cancelada`).

## Segurança

- Prepared statements em todas as consultas (proteção contra SQL injection)
- `htmlspecialchars` em toda saída (proteção contra XSS)
- Senha com hash, sessões com cookie `httponly` e `SameSite=Lax`
- Token CSRF em todos os formulários do painel e da reserva
- Validação no servidor (datas, capacidade, e-mail, conflito de período)

## Estrutura de pastas

```
├── index.php                 # Ponto de entrada e roteamento das páginas
├── assets/
│   └── style.css             # Visual azul-marinho e dourado, responsivo
├── includes/
│   ├── db.php                # Conexão SQLite, tabelas e dados de exemplo
│   ├── helpers.php           # Segurança, formatação e regra de conflito
│   ├── layout.php            # Cabeçalho, menu e rodapé
│   └── pages/
│       ├── publico.php       # Área do hóspede
│       └── admin.php         # Login, dashboard, quartos, hóspedes, reservas e mapa
├── data/
│   └── hotel.db              # Banco SQLite (criado na 1ª execução, fora do Git)
├── .gitignore                # Impede o banco de dados de ir ao GitHub
└── README.md
```

## Licença

Projeto de estudo/portfólio. Código e dados fictícios de autoria de Patricia.
