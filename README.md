# Gestão Financeira

Plataforma de gestão financeira em PHP/Laravel com Blade: contas, lançamentos, orçamentos, recorrências e importação de extrato.

![Painel](docs/painel.png)

## Funcionalidades

- Painel com saldo, previsão do mês, fluxo de 6 meses, despesas por categoria e orçamentos.
- Lançamentos à vista ou parcelados, com filtros, e transferências entre contas.
- Recorrências geradas automaticamente, em fila.
- Importação de extrato CSV que pode ser repetida sem duplicar.
- API REST com token (Sanctum).
- Demonstração em um clique, com dados fictícios isolados por visitante.

## Stack e qualidade

Laravel 13, Blade, Tailwind CSS, PostgreSQL, filas e agendador, PHPUnit, Larastan (nível 6), Pint, Docker, GitHub Actions.

## Rodando com Docker

```bash
cp .env.example .env
echo "APP_KEY=base64:$(openssl rand -base64 32)" >> .env
docker compose up -d --build   # http://localhost:8000
```

## Rodando sem Docker

Requer PHP 8.3+, Composer, Node 22 e PostgreSQL (dados de conexão no `.env`).

```bash
make setup
php artisan migrate
php artisan serve      # e, em outro terminal: php artisan queue:work
make check             # estilo, análise estática e testes
```

## API

```bash
curl -X POST localhost:8000/api/tokens -H 'Accept: application/json' -d email=voce@exemplo.com -d password=suasenha -d device=cli
curl localhost:8000/api/summary?month=2026-03 -H 'Accept: application/json' -H 'Authorization: Bearer TOKEN'
```

| Método | Rota | Uso |
|---|---|---|
| POST | `/api/tokens` | gera um token de 30 dias |
| GET | `/api/transactions?month=AAAA-MM` | lista lançamentos |
| POST | `/api/transactions` | cria, inclusive parcelado |
| GET | `/api/summary?month=AAAA-MM` | saldo, previsão, receitas e despesas |

## Deploy gratuito (Render + Neon)

Crie o banco no [Neon](https://neon.com), crie um Blueprint no [Render](https://render.com) apontando para este repositório e preencha `APP_KEY`, `APP_URL` e `DB_URL`. No plano gratuito o serviço dorme sem acessos, e o agendador só roda enquanto está acordado.

Mais detalhes em [docs/ARQUITETURA.md](docs/ARQUITETURA.md).
