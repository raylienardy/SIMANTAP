# SIMANTAP - PHP 8.2 Apache Web Image
FROM php:8.2-apache

# Enable required Apache modules
RUN a2enmod rewrite headers

# Enable PDO and pdo_mysql PHP extensions (pdo is bundled, pdo_mysql is installed here)
RUN docker-php-ext-install pdo_mysql

# Document root is the mounted app/ directory (see docker-compose.yml)
# PHP development configuration kept simple for academic use
RUN printf 'display_errors = On\nerror_reporting = E_ALL\n' \
    > /usr/local/etc/php/conf.d/simantap.ini

# Health endpoint for container health checks (does not touch application code)
RUN printf '<?php http_response_code(200); echo "OK";' \
    > /var/www/html/health.php

EXPOSE 80
