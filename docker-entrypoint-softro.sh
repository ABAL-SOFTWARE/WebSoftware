#!/bin/sh
set -e

THEME_DST="/var/www/html/wp-content/themes/softro-wp"

# Si no es un bind mount local, sincronizar el tema empaquetado en la imagen hacia wp_data
# (evita 404 por bind mounts obsoletos cuando Dokploy reemplaza el directorio del repo)
if ! grep -qs " ${THEME_DST} " /proc/mounts; then
  mkdir -p /var/www/html/wp-content/themes
  rm -rf "${THEME_DST}"
  cp -a /usr/src/softro-wp "${THEME_DST}"
  chown -R www-data:www-data "${THEME_DST}"
fi

exec docker-entrypoint.sh "$@"
