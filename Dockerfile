FROM dunglas/frankenphp:php8.6

ENV SERVER_NAME=':80'
ENV FRANKENPHP_CONFIG='worker /app/public/index.php'

ENV APP_ENV='prod'
ENV APP_DEBUG='0'
ENV APP_SECRET=''
ENV SENTRY_DSN=''

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=ghcr.io/mlocati/install-php-extensions /usr/bin/install-php-extensions /usr/local/bin/
COPY --from=composer /usr/bin/composer /usr/bin/composer
RUN install-php-extensions apcu mbstring intl zip

RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY <<-EOF /usr/local/etc/php/conf.d/local.ini
	date.timezone = "Europe/Berlin"
	short_open_tag = Off
	expose_php = Off
	opcache.preload_user = root
	opcache.preload = /app/config/preload.php
	register_argc_argv = On
EOF

RUN useradd app \
	&& setcap -r /usr/local/bin/frankenphp \
	&& chown -R app:app /config/caddy /data/caddy /app
USER app

COPY --chown=app:app . /app
RUN composer install --no-dev --optimize-autoloader -d /app/ \
    && /app/bin/console asset-map:compile

#RUN install-php-extensions pcov && echo 'pcov.enabled = 1' > /usr/local/etc/php/conf.d/pcov.ini
