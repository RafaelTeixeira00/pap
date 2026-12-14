# Configuração da autenticação

Esta área usa PHP com MySQL/MariaDB. No XAMPP, inicia Apache e MySQL antes de configurar.

1. No phpMyAdmin, importa `database/auth-schema.sql` para criar a base de dados, as contas, as marcações e as configurações do ginásio. Se já tinhas importado o esquema antigo, importa também `database/pap-upgrade.sql`.
2. Cria a pasta privada `C:\xampp\pap-private-data`, fora da pasta pública `htdocs`.
3. Copia `php/auth-config.example.php` para `C:\xampp\pap-private-data\auth-config.php` e ajusta o utilizador e a palavra-passe MySQL. O ficheiro privado contém credenciais e não deve ser publicado.
4. No PowerShell, cria primeiro a conta de administrador:

   ```powershell
   powershell -ExecutionPolicy Bypass -File C:\xampp\htdocs\pap\scripts\create-admin.ps1
   ```

   O script usa `PowerLiftGym0@gmail.com` e pede a palavra-passe sem a mostrar no terminal. Usa uma palavra-passe com pelo menos 12 caracteres.
5. Garante que esse email é o único administrador:

   ```powershell
   C:\xampp\php\php.exe C:\xampp\htdocs\pap\php\admincheck.php
   ```

   `php/admincheck.php` só pode ser executado por linha de comandos; não está disponível como página web.
6. Para criar contas de clientes pela receção, usa:

   ```powershell
   powershell -ExecutionPolicy Bypass -File C:\xampp\htdocs\pap\scripts\create-client.ps1
   ```

   Introduz nome, email e uma palavra-passe inicial com pelo menos 12 caracteres. A palavra-passe é pedida sem aparecer no terminal; comunica-a ao cliente por um canal seguro.
7. O administrador inicia sessão em `php/SignIn.php` e é encaminhado para `php/admin.php`. Qualquer pessoa pode criar uma conta de cliente em `php/registar.php` e, após o registo, acede a `php/area-cliente.php` para consultar e cancelar as suas marcações futuras. O registo público não permite criar contas de administrador nem usar o email reservado.
8. Em `php/admin-config.php`, configura telefone, morada e preços reais. Os pedidos de sessão e aula são guardados na tabela `bookings`; o tipo de aula fica registado em `class_key`. Os pedidos e os inícios de sessão enviam notificações para `PowerLiftGym0@gmail.com` através do `mail()` do PHP. A notificação de início de sessão é enviada em segundo plano para não atrasar o acesso ao painel.
9. Para ativar a entrega pelo Gmail no XAMPP:
   - Na conta Gmail, ativa a verificação em dois passos e cria uma palavra-passe de aplicação. Não uses a palavra-passe normal da conta.
   - Em `C:\xampp\sendmail\sendmail.ini`, configura:

     ```ini
     smtp_server=smtp.gmail.com
     smtp_port=587
     smtp_ssl=auto
     auth_username=PowerLiftGym0@gmail.com
     auth_password=SUBSTITUIR_PELA_PALAVRA_PASSE_DE_APLICACAO
     force_sender=PowerLiftGym0@gmail.com
     ```

     Substitui o valor de exemplo pela palavra-passe de aplicação, sem espaços.
   - Em `C:\xampp\php\php.ini`, na secção `[mail function]`, configura `sendmail_path = "\"C:\xampp\sendmail\sendmail.exe\" -t"` e reinicia o Apache.
   - Mantém a palavra-passe apenas na configuração local do XAMPP; nunca a coloques no projeto nem a partilhes. Se o envio falhar, consulta o registo de erros do PHP/Apache.
10. A página `php/privacidade.php` é um modelo inicial para o projeto. Antes de publicar, confirma a identificação legal do responsável, a morada e os prazos de conservação dos dados.

As marcações antigas guardadas em `C:\xampp\pap-private-data\horarios.jsonl` não são importadas automaticamente; conserva esse ficheiro como arquivo.

O exemplo de configuração usa os valores de desenvolvimento comuns do XAMPP (`root` sem palavra-passe). Isto não é adequado para um servidor público: cria um utilizador MySQL próprio, define uma palavra-passe forte, configura HTTPS e limita o acesso à pasta privada antes de publicar o site.
