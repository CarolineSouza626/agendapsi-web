# AgendaPsi Web

Sistema web responsivo para a gestão administrativa de uma clínica de psicologia.

## Funcionalidades

- Visão geral da rotina da clínica;
- Cadastro de psicólogos e pacientes;
- Agenda diária com filtro por data e profissional;
- Controle de status das sessões;
- Bloqueio de horário duplicado para o mesmo profissional;
- Layout responsivo para computador, tablet e celular;
- Banco SQLite criado automaticamente;
- Dados fictícios para demonstração.

> O projeto não armazena prontuários, diagnósticos, laudos ou informações clínicas.

## Tecnologias

- PHP 8.2;
- SQLite e PDO;
- HTML5, CSS e JavaScript;
- Docker opcional.

## Executar com PHP

Requisitos: PHP 8.2 ou superior e extensões `pdo_sqlite` e `sqlite3` habilitadas.

```bash
php -S 0.0.0.0:8000 -t public
```

Acesse `http://localhost:8000`. O banco será criado automaticamente em
`database/agendapsi.sqlite`.

## Executar com Docker

```bash
docker compose up --build
```

Acesse `http://localhost:8080`.

## Reiniciar os dados de demonstração

```bash
php scripts/reset_database.php
```

Abra o sistema novamente para recriar o banco.

## Segurança e privacidade

Este repositório deve usar somente dados fictícios. Uma versão real exige
autenticação, autorização por perfil, logs, política de retenção, backups,
criptografia e controles específicos para dados pessoais.
