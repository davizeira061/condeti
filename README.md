# Gestão de Demandas (PHP + MySQL + Bootstrap 5)

Pequeno sistema para gerenciar demandas e andamentos, mobile-first.

## Instalação rápida

### Opção 1: Setup Automático (Recomendado)
1. Copie a pasta `condeti` para o diretório do seu servidor (ex: `/var/www/html/condeti`).
2. Acesse `http://localhost/condeti/setup.php` no navegador.
3. Preencha as configurações do banco de dados e execute o setup.
4. Use as credenciais padrão para fazer login:
   - **Usuário:** admin
   - **Senha:** admin123

### Opção 2: Setup Manual
1. Copie a pasta `condeti` para o diretório do seu servidor.
2. Importe o arquivo SQL `db/init.sql` no MySQL:
   ```bash
   mysql -u root -p < /path/to/condeti/db/init.sql
   ```
3. Ajuste as credenciais em `config.php` se necessário.
4. Acesse `http://localhost/condeti/login.php`.

Arquivos principais

- `db/init.sql` - script de criação do banco e inserts de exemplo.
- `config.php` - conexão PDO, sessão e helpers.
- `index.php` - listagem de demandas.
- `nova_demanda.php` - formulário para criar demanda.
- `detalhes_demanda.php` - visualiza demanda e andamentos.
- `novo_andamento.php` - adiciona andamento.
- `atualizar_status.php` - atualiza status (ex.: finalizar).
- `includes/header.php` / `includes/footer.php` - layout e navbar.
- `assets/css/custom.css` - estilos extras.

Checklist de testes

- [ ] Criar nova demanda
- [ ] Ver listagem e filtrar por status
- [ ] Abrir detalhes e ver histórico
- [ ] Adicionar andamento
- [ ] Finalizar demanda (gera histórico automático)
- [ ] Testar em tela pequena (celular)

## Credenciais Padrão

- **Usuário:** admin  
- **Senha:** admin123

**⚠️ IMPORTANTE:** Altere a senha padrão após o primeiro acesso e remova o arquivo `setup.php` por segurança.

## Segurança e melhorias futuras

- Sistema agora usa autenticação com hash de senha (password_hash/password_verify).
- Em produção: use HTTPS, proteção CSRF, validações adicionais e senhas mais fortes.
- Sugestão PWA: adicionar `manifest.json`, service worker simples e icons para instalar como app.
