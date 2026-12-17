
FROM php:8.3-apache

# Install PHP extensions and required dependencies.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libcurl4-openssl-dev \
    && docker-php-ext-install pdo_mysql curl \
    && rm -rf /var/lib/apt/lists/*

# Ensure Apache loads exactly one MPM.
# PHP mod_php requires the prefork MPM.
RUN set -eux; \
    rm -f /etc/apache2/mods-enabled/mpm_*.load \
          /etc/apache2/mods-enabled/mpm_*.conf; \
    a2enmod mpm_prefork; \
    MPM_COUNT="$(apache2ctl -M 2>&1 | grep -Ec 'mpm_[[:alnum:]_]+_module' || true)"; \
    echo "Enabled Apache MPM count: ${MPM_COUNT}"; \
    test "${MPM_COUNT}" -eq 1; \
    apache2ctl -M 2>&1 | grep -q 'mpm_prefork_module'; \
    a2enmod rewrite headers

# PHP configuration.
RUN printf '%s\n' \
    'upload_max_filesize=6M' \
    'post_max_size=8M' \
    'max_execution_time=60' \
    'date.timezone=Asia/Tehran' \
    > /usr/local/etc/php/conf.d/taranom.ini

WORKDIR /var/www/html

COPY . /var/www/html/

COPY docker/000-default.conf /etc/apache2/sites-available/000-default.conf

COPY docker/railway-entrypoint.sh /usr/local/bin/railway-entrypoint

RUN chmod +x /usr/local/bin/railway-entrypoint \
    && php -m | grep -qi '^fileinfo$'

EXPOSE 8080

CMD ["/usr/local/bin/railway-entrypoint"]
