FROM php:8.2-apache
RUN docker-php-ext-install opcache && a2enmod rewrite headers remoteip expires
COPY docker/apache.conf /etc/apache2/conf-enabled/turkcelik.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/turkcelik.ini
COPY docker/baslat.sh /usr/local/bin/baslat.sh
COPY . /var/www/html
# Yüklenen görseller kalıcı alanda durur; ilk kurulumda buradan kopyalanır
RUN cp -r /var/www/html/uploads /opt/ilk-uploads && rm -rf /var/www/html/docker && mkdir -p /var/www/html/data && chown -R www-data:www-data /var/www/html/data /var/www/html/uploads
EXPOSE 80
HEALTHCHECK --interval=30s --timeout=8s --start-period=60s --retries=3 CMD curl -fsS -o /dev/null http://localhost/robots.txt || exit 1
CMD ["sh", "/usr/local/bin/baslat.sh"]
