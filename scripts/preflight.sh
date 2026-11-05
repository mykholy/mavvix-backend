#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
echo '[1/5] PHP syntax'
while IFS= read -r -d '' f; do php -l "$f" >/dev/null; done < <(find app bootstrap config database routes public tests -type f -name '*.php' -print0)
echo '[2/5] required Laravel deployment directories'
for dir in resources/views storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache; do
 if [ ! -d "$dir" ]; then
  echo "FAIL: missing required Laravel directory: $dir"
  exit 1
 fi
done
echo '[3/5] composer manifest'
php -r '$j=json_decode(file_get_contents("composer.json"),true); if (!is_array($j)||!isset($j["require"]["laravel/framework"])) exit(1);'
echo '[4/5] sensitive files'
test ! -f .env || echo 'NOTICE: local .env exists; make sure it is ignored.'
if find . -name '*.sql' -o -name '*.dump' | grep -q .; then echo 'NOTICE: review any local dump before git add.'; fi
echo '[5/5] runtime'
if [ -f vendor/autoload.php ]; then
 php artisan route:list --path=api
 php artisan test
else echo 'PENDING: vendor/ absent; run composer install and full tests on a PHP 8.3+ host.'; fi
echo 'Static checks complete; do not claim full runtime coverage without vendor.'
