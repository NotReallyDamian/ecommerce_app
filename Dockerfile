FROM node:20-slim AS mailer
WORKDIR /m
COPY mailer-service/package*.json ./
RUN npm install --omit=dev

FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libssl-dev pkg-config \
 && pecl install mongodb && docker-php-ext-enable mongodb \
 && a2enmod headers \
 && rm -rf /var/lib/apt/lists/*
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" 
COPY --from=mailer /usr/local/bin/node /usr/local/bin/node
WORKDIR /var/www/html
COPY . .
COPY --from=mailer /m/node_modules ./mailer-service/node_modules
COPY docker/security.conf /etc/apache2/conf-available/security-shop.conf
RUN a2enconf security-shop \
 && sed -i 's/Listen 80/Listen ${PORT}/' /etc/apache2/ports.conf \
 && sed -i 's/:80>/:${PORT}>/' /etc/apache2/sites-available/000-default.conf \
 && mkdir -p storage && chown -R www-data:www-data storage \
 && chmod +x docker/start.sh
ENV PORT=10000
CMD ["docker/start.sh"]