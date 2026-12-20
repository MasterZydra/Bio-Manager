FROM serversideup/php:8.6-fpm-apache

WORKDIR /var/www/html

COPY --chown=www-data:www-data composer.json composer.lock ./

RUN composer install --no-dev --prefer-dist --optimize-autoloader --no-progress

COPY --chown=www-data:www-data . .

USER root

RUN apt update ; \
    apt upgrade -y ; \
    # Rename env.example so that .env exists
    mv .env.example .env; \
    # Add bioman-automations to startup
    mkdir /etc/s6-overlay/scripts ; \
    mv ./bioman-automations /etc/s6-overlay/scripts/bioman-automations ; \
    sed -i 's/\r$//' /etc/s6-overlay/scripts/bioman-automations ; \
    # chown root:root /etc/s6-overlay/scripts/bioman-automations ; \
    chmod ugo+x /etc/s6-overlay/scripts/bioman-automations ; \
    mkdir /etc/s6-overlay/s6-rc.d/bioman-automations ; \
    echo "/etc/s6-overlay/scripts/bioman-automations" > /etc/s6-overlay/s6-rc.d/bioman-automations/up ; \
    echo "oneshot" > /etc/s6-overlay/s6-rc.d/bioman-automations/type ; \
    touch /etc/s6-overlay/s6-rc.d/bioman-automations/dependencies ; \
    mkdir -p /etc/s6-overlay/user-bundles.d/user/contents.d ; \
    touch /etc/s6-overlay/user-bundles.d/user/contents.d/bioman-automations

USER www-data

EXPOSE 8080
