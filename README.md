# Prainha Vôlei

Sistema web para gerenciamento de quadras de vôlei de praia, reservas e acessos da equipe. Desenvolvido com Laravel 12, Blade e SQLite.

## Instalação local

Após clonar o repositório, entre na pasta do projeto e execute os comandos:

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate
npm install
```

O arquivo `.env` não é enviado ao GitHub por questões de segurança. Por isso, é necessário criá-lo a partir do `.env.example` na primeira configuração do projeto em cada computador.

O sistema utiliza SQLite por padrão. Certifique-se de que o banco de dados esteja configurado corretamente no `.env`.

## Executando o projeto

Abra dois terminais no VS Code:

**Terminal 1 — Laravel**

```bash
php artisan serve
```

**Terminal 2 — Vite**

```bash
npm run dev
```

Acesse pelo navegador:

http://127.0.0.1:8000

## Funcionalidades

- Consulta de quadras ativas e reservas.
- Verificação de disponibilidade antes de reservar.
- Reservas com duração de 1 a 3 horas.
- Valor de R$ 35,00 por hora.
- Painel administrativo restrito à equipe.
- Confirmação e exclusão de reservas.
- Controle de pagamentos recebidos.
- Cadastro do primeiro administrador.
- Gerenciamento de acessos da equipe.

## Administração

Para criar a primeira conta administrativa, configure `ADMIN_EMAIL` e `ADMIN_PASSWORD` no arquivo `.env` antes de executar as migrações e os seeders.

Os administradores podem criar ou excluir outras contas em **Gerenciar acessos da equipe**.

## Reservas e pagamentos

As reservas são registradas inicialmente como **Aguardando confirmação**. O administrador acompanha o cálculo do valor conforme a duração e atualiza manualmente o status do pagamento para pendente ou pago.

As reservas ocupam o horário até serem canceladas.

---

**Prainha Vôlei** — Jogo bom é jogo com vista pro mar. 
