# SIMANTAP - Nginx web server image (Stage 3 Fase 2)
# Hanya membawa konfigurasi server; source code di-mount read-only dari ./app
# saat runtime oleh docker-compose.yml.
FROM nginx:alpine

# Server block: routing PHP ke php-fpm:9000 + aturan penolakan file sensitif
COPY conf.d/default.conf /etc/nginx/conf.d/default.conf
