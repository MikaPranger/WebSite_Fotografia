# Josefina Silva Photography — Projeto PAP

Site para uma fotógrafa profissional: portefólio, serviços, reservas de sessões online e um
back-office para gerir tudo. Projeto de Aptidão Profissional (PAP).

**Demonstração online:** https://mikapranger.github.io/WebSite_Fotografia/
A demo é uma cópia estática do site e os formulários não guardam dados, porque o GitHub Pages
não executa PHP. Uma faixa no fundo da página permite mudar entre as três vistas:

- **Visitante:** o site público, tal como um cliente o vê.
- **Como administrador:** o site público com sessão de administrador, com o link Admin no menu, os botões para adicionar e apagar imagens e serviços e o calendário com as reservas de todos os clientes.
- **Back-office:** o painel de gestão (reservas, utilizadores, serviços, galeria e mensagens).

## Funcionalidades

**Site público**
- Página inicial com slideshow. As imagens e os títulos são escolhidos no back-office.
- Galeria com lightbox (ver em ecrã inteiro e navegar com as setas).
- Serviços com preço, descrição e fotografias.
- Reservas com calendário: mostra os dias livres, parcialmente ocupados e lotados, e só deixa escolher horas livres.
- Formulário de contacto, com mensagens guardadas na base de dados.
- Registo, login e área de cliente: editar dados, mudar a palavra-passe, ver e cancelar reservas.
- Design responsivo (computador, tablet e telemóvel).

**Back-office (administrador)**
- Painel com estatísticas e próximas reservas.
- Reservas: filtros, calendário mensal, confirmar, cancelar, editar e arquivar.
- Utilizadores: pesquisar, editar, ativar e desativar.
- Serviços: criar, editar, ativar e desativar.
- Galeria: enviar imagens, ordenar arrastando, escolher as imagens do slideshow.
- Mensagens de contacto: marcar como lida e responder por email.

## Tecnologias

PHP 8 · MySQL 8 · HTML5 · CSS3 · JavaScript (sem frameworks)

## Segurança

- Consultas preparadas (*prepared statements*) em todas as consultas, contra SQL injection.
- Escape de todo o conteúdo mostrado (`e()`), contra XSS.
- Tokens CSRF em todos os formulários. Ações que alteram dados só por POST.
- Palavras-passe com `password_hash` / `password_verify`. O ID de sessão é regenerado no login.
- Uploads verificados pelo conteúdo real do ficheiro (tipo MIME e dimensões), com nome aleatório e limite de 8 MB. Na pasta de uploads não é possível executar scripts.
- As pastas `includes/` não podem ser abertas pelo browser (`.htaccess`).

## Instalar localmente (WAMP / XAMPP)

1. Copiar a pasta do projeto para `C:\wamp64\www\` (ou `htdocs` no XAMPP).
2. Importar `database.sql` no phpMyAdmin (separador **Importar**). Isto cria a base de dados `josefinasilvaphotography`.
3. Se necessário, ajustar os dados de ligação em `includes/config.php`.
4. Abrir `http://localhost/Projeto_PAP_Fotografia_Mika/`.

**Contas de teste** (criadas pelo `database.sql`):

| Tipo          | Email                    | Palavra-passe |
|---------------|--------------------------|---------------|
| Administrador | admin@josefinasilva.pt   | Admin123!     |
| Cliente       | cliente@exemplo.pt       | Cliente123!   |

## Estrutura

```
├── Homepage.php, galeria_ver.php, Servicos_ver.php, Sobre.php, Contacto.php
├── Reservar.php, Login.php, Registar.php, pagina_utilizador.php, logout.php
├── includes/        configuração, funções comuns, cabeçalho e rodapé
├── admin/           back-office (páginas, CSS, JS, imagens enviadas)
├── css/ js/ imagens/
├── database.sql     estrutura da base de dados + dados iniciais
├── ferramentas/     gerador da demo estática
└── docs/            demo estática (publicada no GitHub Pages)
```

## Voltar a gerar a demo estática

A demo é gerada a partir do site PHP, usando uma base de dados à parte só com dados fictícios.
Os comandos são para o **Git Bash**:

```bash
# 1. criar a base de dados de demonstração
sed 's/`josefinasilvaphotography`/`josefinasilvaphotography_demo`/g' database.sql | mysql -u root
mysql -u root --default-character-set=utf8mb4 < ferramentas/demo_dados.sql

# 2. arrancar um servidor PHP temporário com essa base de dados (deixar a correr)
PAP_DB_NAME=josefinasilvaphotography_demo php -S 127.0.0.1:8099

# 3. noutra janela: gerar a pasta docs/
php ferramentas/gerar_demo.php . http://127.0.0.1:8099
```

---
Projeto desenvolvido por Mika no âmbito da PAP.
