# SIMANTAP - Standalone Nginx web server image
FROM nginx:alpine

# Server block configuration
COPY docker/nginx/conf.d/default.conf /etc/nginx/conf.d/default.conf

# Application Static Assets & PHP scripts embedded for try_files check
COPY app/ /var/www/html/
RUN chown -R nginx:nginx /var/www/html || true
