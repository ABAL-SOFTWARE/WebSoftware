FROM wordpress:latest

COPY wp-content/themes/softro-wp /usr/src/softro-wp
COPY docker-entrypoint-softro.sh /usr/local/bin/docker-entrypoint-softro.sh
RUN chmod +x /usr/local/bin/docker-entrypoint-softro.sh

ENTRYPOINT ["docker-entrypoint-softro.sh"]
CMD ["apache2-foreground"]
