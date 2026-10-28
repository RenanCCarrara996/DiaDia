# 1. Pega uma imagem oficial do PHP com servidor Apache pronto
FROM php:8.2-apache

# 2. Instala a extensão do MySQLi (vital para o seu conexao.php funcionar)
RUN docker-php-ext-install mysqli && docker-php-ext-enable mysqli

# 3. Copia todos os seus arquivos da pasta local para a pasta pública do Apache no servidor
COPY . /var/www/html/

# 4. Libera a porta 80 para a internet acessar o seu site
EXPOSE 80