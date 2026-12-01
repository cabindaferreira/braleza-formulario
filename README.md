# Formulário de pré-inscrição — Braleza

Formulário de inscrição em PHP + MySQL, ao estilo do Tally, feito para a **Braleza Travel**
(pré-inscrição para bolsas de estudo). Em produção em https://form.braleza.com.

## O que faz
- Formulário de uma página, responsivo, com validação no servidor e proteção CSRF.
- **Pontuação automática** de cada inscrição (situação, disponibilidade para investir,
  passaporte, acompanhante, compromisso) e separação em *Prioritários* / *Outros*.
- Email de aviso à equipa por cada inscrição.
- **Painel de administração** com login: indicadores (total, prioritários, hoje, com passaporte,
  províncias), filtros, ficha completa de cada inscrito e exportação CSV.
- Botão de contacto por WhatsApp.

## Estrutura
| Pasta | Conteúdo |
|---|---|
| `public/` | Raiz pública do site: `index.php` (formulário), `admin.php` (painel), `assets/` |
| `form-data/` | Fora da raiz pública: `lib.php` (lógica, base de dados, pontuação) e a configuração |
| `schema.sql` | Estrutura da base de dados |

## Instalar
1. Criar a base de dados e importar `schema.sql`.
2. Copiar `form-data/config.example.php` para `form-data/config.php` e preencher a base de dados,
   o email do administrador e o `admin_hash` (`php -r "echo password_hash('a-sua-senha', PASSWORD_DEFAULT);"`).
3. Apontar o domínio para `public/` e ajustar o caminho de `require` em `public/index.php` e
   `public/admin.php` para a pasta `form-data/`.

PHP 8.2 · MySQL/MariaDB · sem dependências externas.
