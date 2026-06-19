# Esfiharia - Clube de Fidelidade (Versão Básica)

Sistema básico de cadastro de clientes, registro de compras com geração
automática de pontos e resgate de prêmios.

## Instalação (XAMPP)

1. Copie a pasta `esfiharia` inteira para `htdocs` (ex: `C:\xampp\htdocs\esfiharia`).
2. Abra o **phpMyAdmin** e importe o arquivo `database.sql`
   (cria o banco `esfiharia_fidelidade` com as tabelas e dados iniciais).
3. Confira o arquivo `config/database.php`:
   - Usuário padrão: `root`
   - Senha padrão: vazio (`''`)
   - Ajuste se o seu MySQL tiver senha configurada.
4. Acesse no navegador: `http://localhost/esfiharia/index.php`

## Páginas

- **index.php** — Painel principal (dashboard + lista de clientes)
- **cadastro_cliente.php** — Cadastro de novo cliente
- **registrar_compra.php** — Registrar uma compra e gerar pontos automaticamente
- **resgatar_pontos.php** — Trocar pontos do cliente por prêmios

## Regra de pontuação

Definida na tabela `regras_pontos`. Por padrão:
- A cada R$ 1,00 gasto = 1 ponto.

Para alterar (ex: R$ 1,00 = 2 pontos), edite a linha da tabela
`regras_pontos` no phpMyAdmin.

## Prêmios

Cadastrados na tabela `premios`. Já vêm com exemplos:
- 100 pontos → R$ 10 de desconto
- 200 pontos → R$ 25 de desconto
- 300 pontos → 1 Esfiha grátis
- 500 pontos → Combo grátis

Para adicionar/editar prêmios, use o phpMyAdmin (ou crie depois uma
tela administrativa para isso).

## Próximos passos sugeridos

- Tela de login para clientes e administradores
- Área administrativa (editar/excluir clientes, histórico de compras)
- QR Code / carteirinha digital
- Bônus de aniversário e indicação de amigos
- Integração com WhatsApp
