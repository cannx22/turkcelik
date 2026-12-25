#!/bin/sh
# Kapsayıcı açılışı: ilk kurulum, saatlik fiyat güncelleme ve Apache
set -e
KOK="${KOK:-/var/www/html}"; ILK="${ILK:-/opt/ilk-uploads}"
calistir() { su -s /bin/sh www-data -c "cd '$KOK' && php $1"; }
mkdir -p "$KOK/data" "$KOK/uploads"
# Görseller yalnızca ilk kurulumda kopyalanır; panelden silinen geri gelmez
[ -f "$KOK/data/site.db" ] || cp -rn "$ILK/." "$KOK/uploads/"
cp "$ILK/.htaccess" "$KOK/uploads/.htaccess"
chown -R www-data:www-data "$KOK/data" "$KOK/uploads"
calistir "kur.php --hesap"
(
  while true; do
    if [ -f "$KOK/data/.kuruldu" ]; then calistir cron.php || true
    elif calistir "kur.php --gecmis"; then touch "$KOK/data/.kuruldu"; fi
    sleep "${ARALIK:-3600}"
  done
) &
exec apache2-foreground
