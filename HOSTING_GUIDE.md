# 🚀 Gestão de Demandas - Guia de Hospedagem

## 📋 Requisitos do Sistema

### Servidor Web
- **PHP:** 7.4+ ou 8.0+ (recomendado)
- **MySQL:** 5.7+ ou 8.0+ (ou MariaDB 10.3+)
- **Servidor Web:** Apache ou Nginx
- **Extensões PHP obrigatórias:**
  - `pdo_mysql`
  - `mbstring`
  - `json`
  - `session`

### Hospedagem Compatível
✅ **Testado e funcionando:**
- cPanel (Hostgator, Hostinger, etc.)
- Plesk
- DirectAdmin
- Hospedagem compartilhada
- VPS/Cloud (DigitalOcean, AWS, etc.)
- Localhost (XAMPP, WAMP, LAMP)

## 🎯 Instalação Rápida (3 Passos)

### 1️⃣ **Upload dos Arquivos**
```bash
# Faça upload de todos os arquivos para a pasta do seu domínio
# Exemplo: public_html/ ou www/ ou htdocs/
```

### 2️⃣ **Execute o Instalador**
```
https://seudominio.com/install.php
```

### 3️⃣ **Exclua o Instalador**
```bash
# IMPORTANTE: Após a instalação, exclua por segurança:
rm install.php
```

## 🔧 Configuração Manual (Avançada)

### Se preferir configurar manualmente:

1. **Crie o banco de dados** no painel da hospedagem
2. **Importe o SQL:**
   ```bash
   mysql -u usuario -p nome_banco < db/init.sql
   ```
3. **Configure config.php:**
   ```php
   $DB_HOST = 'localhost';        // Host do banco
   $DB_NAME = 'seu_banco';        // Nome do banco
   $DB_USER = 'seu_usuario';      // Usuário do banco  
   $DB_PASS = 'sua_senha';        // Senha do banco
   ```

## 🏗️ Estrutura de Arquivos Final

```
/
├── 📁 assets/
│   └── 📁 css/
│       └── custom.css
├── 📁 includes/
│   ├── header.php
│   └── footer.php
├── 📄 index.php              # Página principal
├── 📄 login.php              # Login
├── 📄 logout.php             # Logout
├── 📄 nova_demanda.php       # Criar demanda
├── 📄 detalhes_demanda.php   # Ver demanda
├── 📄 novo_andamento.php     # Adicionar andamento
├── 📄 atualizar_status.php   # Atualizar status
├── 📄 usuarios.php           # Gerenciar usuários (admin)
├── 📄 config.php             # Configurações
├── 📄 manifest.json          # PWA
├── 📄 sw.js                  # Service Worker
├── 📄 .htaccess              # Configurações Apache
└── 📄 README.md              # Documentação
```

## ⚙️ Configurações de Hospedagem Específicas

### 🔹 **cPanel/Hostgator/Hostinger**
1. **Acesse File Manager** ou use FTP
2. **Upload para public_html/**
3. **MySQL Databases** → Criar banco
4. **Execute install.php**

### 🔹 **Plesk**
1. **File Manager** → Upload para httpdocs/
2. **Databases** → Add Database
3. **Execute install.php**

### 🔹 **VPS/Cloud (Ubuntu/CentOS)**
```bash
# Instalar dependências
sudo apt update
sudo apt install apache2 php mysql-server php-mysql php-mbstring

# Configurar Apache
sudo a2enmod rewrite
sudo systemctl restart apache2

# Upload e configurar
```

### 🔹 **Docker (Opcional)**
```yaml
version: '3.8'
services:
  web:
    image: php:8.1-apache
    ports: ["80:80"]
    volumes: ["./:/var/www/html"]
  mysql:
    image: mysql:8.0
    environment:
      MYSQL_ROOT_PASSWORD: senha
      MYSQL_DATABASE: condeti
```

## 🔒 Configurações de Segurança

### Após a instalação:
1. **Exclua install.php** ⚠️
2. **Altere a senha padrão**
3. **Configure HTTPS** (SSL)
4. **Backup regular** do banco
5. **Atualizações** periódicas

### .htaccess (criado automaticamente):
```apache
# Bloquear arquivos sensíveis
<FilesMatch "\.(sql|log|txt)$">
    Deny from all
</FilesMatch>

# Forçar HTTPS (opcional)
# RewriteEngine On
# RewriteCond %{HTTPS} off
# RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

## 📱 Recursos PWA (Progressive Web App)

### O sistema inclui:
✅ **Manifest.json** - Para instalação como app  
✅ **Service Worker** - Cache offline básico  
✅ **Meta tags** - Compatibilidade iOS/Android  
✅ **Ícones** - Gerados automaticamente  

### Para ativar PWA:
1. **Configure HTTPS** (obrigatório)
2. **Teste no Chrome**: Menu → "Instalar app"
3. **iOS Safari**: Compartilhar → "Adicionar à tela inicial"

## 🆘 Solução de Problemas

### ❌ **Erro de conexão com banco**
```
Solução: Verifique credenciais no config.php
Teste: mysql -u usuario -p -h localhost
```

### ❌ **Erro 500 - Internal Server Error**
```
Solução: Verifique permissões dos arquivos (644/755)
Debug: Ativar error_log no PHP
```

### ❌ **CSS/JS não carregam**
```
Solução: Verifique caminhos no header.php
Teste: Acesse diretamente o arquivo CSS
```

### ❌ **Páginas não encontradas**
```
Solução: Verificar mod_rewrite do Apache
Alternativa: Usar URLs completas (index.php)
```

## 📊 Monitoramento e Manutenção

### Logs importantes:
- **PHP Errors:** `/logs/php_errors.log`
- **Apache Access:** `/var/log/apache2/access.log`
- **MySQL Slow Query:** Configurar no MySQL

### Backup automático (sugestão):
```bash
#!/bin/bash
# backup.sh - Execute via cron
mysqldump -u usuario -p senha condeti > backup_$(date +%Y%m%d).sql
tar -czf site_backup_$(date +%Y%m%d).tar.gz /path/to/condeti/
```

## 🔄 Atualizações Futuras

### Para atualizar o sistema:
1. **Backup** completo (arquivos + banco)
2. **Upload** dos novos arquivos
3. **Execute** scripts de migração (se houver)
4. **Teste** todas as funcionalidades

## 📞 Suporte

### Informações técnicas:
- **Versão:** 1.0.0
- **PHP mínimo:** 7.4+
- **MySQL mínimo:** 5.7+
- **Licença:** Open Source

### Em caso de problemas:
1. Verifique logs de erro
2. Teste em ambiente local
3. Confirme requisitos do sistema
4. Verifique permissões de arquivos

---

## 🚀 Pronto para Produção!

Este sistema foi desenvolvido para ser **plug-and-play** em qualquer hospedagem moderna. O instalador automático cuida de toda a configuração técnica.

**Tempo estimado de instalação:** 5-10 minutos  
**Dificuldade:** ⭐⭐ (Fácil)

> 💡 **Dica:** Use sempre HTTPS em produção para aproveitar todos os recursos PWA!