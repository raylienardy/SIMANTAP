# SIMANTAP - PHP 8.2 FPM Application Runtime Image (Stage 3, Fase 1)
# Baseline Apache: docker/php/Dockerfile (TIDAK diubah — tetap tersedia untuk rollback)
FROM php:8.2-fpm

# ---------------------------------------------------------------------------
# Audit ekstensi (dibanding baseline Apache php:8.2-apache):
#   - Baseline hanya memasang: pdo_mysql (pdo sudah bundled)
#   - Modul lain yang dibutuhkan app (session, mbstring, json, openssl, ...)
#   -   sudah termasuk default di image resmi php:8.2-fpm
#   - Modul Apache-specific (a2enmod rewrite/headers) TIDAK relevan untuk FPM
# Kesimpulan: cukup pasang pdo_mysql.
# ---------------------------------------------------------------------------
RUN docker-php-ext-install pdo_mysql

# Konfigurasi PHP environment aplikasi (memory_limit = ESTIMATE, divalidasi via docker stats)
COPY simantap.ini /usr/local/etc/php/conf.d/simantap.ini

# Konfigurasi pool PHP-FPM (nilai ESTIMATE sesuai rencana Stage 3)
COPY www.conf /usr/local/etc/php-fpm.d/www.conf

# FastCGI runtime healthcheck — disimpan di DALAM image, BUKAN di ./app
COPY healthcheck/probe.php /usr/local/etc/fpm-health/probe.php
COPY healthcheck/probe_target.php /usr/local/etc/fpm-health/probe_target.php

# Healthcheck KONFIGURASI: gagal build jika konfigurasi pool rusak
RUN php-fpm -t

# FastCGI hanya untuk komunikasi internal container/jaringan (simantap-net).
# EXPOSE hanya metadata image; TIDAK ada port mapping ke host di Compose.
EXPOSE 9000

# Healthcheck RUNTIME: mengeksekusi PHP nyata via protokol FastCGI (lihat probe.php)
HEALTHCHECK --interval=30s --timeout=10s --start-period=15s --retries=3 \
    CMD ["php", "/usr/local/etc/fpm-health/probe.php"]

CMD ["php-fpm"]
