#!/bin/sh
# Prepara el almacenamiento (volumen persistente) y, en el contenedor web,
# la base de datos. Después ejecuta el comando del servicio.
set -e
cd /app

mkdir -p storage/app/private storage/framework/cache/data \
         storage/framework/sessions storage/framework/views storage/logs
[ -f storage/app/database.sqlite ] || touch storage/app/database.sqlite

if [ "${COUNTIT_ROL:-web}" = "web" ]; then
    php artisan countit:preparar
fi

php artisan optimize >/dev/null

exec "$@"
