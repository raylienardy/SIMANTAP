# SIMANTAP - PHP 8.2 FPM Standalone Application Runtime Image
FROM php:8.2-fpm

RUN docker-php-ext-install pdo_mysql

# Konfigurasi PHP & FPM
COPY docker/php-fpm/simantap.ini /usr/local/etc/php/conf.d/simantap.ini
COPY docker/php-fpm/www.conf /usr/local/etc/php-fpm.d/www.conf

# Healthcheck probe
COPY docker/php-fpm/healthcheck/probe.php /usr/local/etc/fpm-health/probe.php
COPY docker/php-fpm/healthcheck/probe_target.php /usr/local/etc/fpm-health/probe_target.php

# Application Source Code embedded into image
COPY app/ /var/www/html/
RUN chown -R www-data:www-data /var/www/html

RUN php-fpm -t

EXPOSE 9000

HEALTHCHECK --interval=30s --timeout=10s --start-period=15s --retries=3 \
    CMD ["php", "/usr/local/etc/fpm-health/probe.php"]

CMD ["php-fpm"]
