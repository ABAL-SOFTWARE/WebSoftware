FROM wordpress:latest

RUN { \
  echo 'upload_max_filesize = 64M'; \
  echo 'post_max_size = 64M'; \
  echo 'memory_limit = 256M'; \
  echo 'max_execution_time = 300'; \
} > /usr/local/etc/php/conf.d/uploads.ini

COPY wp-content/themes/softro-wp /usr/src/softro-wp
COPY docker-entrypoint-softro.sh /usr/local/bin/docker-entrypoint-softro.sh
RUN chmod +x /usr/local/bin/docker-entrypoint-softro.sh

ENTRYPOINT ["docker-entrypoint-softro.sh"]
CMD ["apache2-foreground"]
