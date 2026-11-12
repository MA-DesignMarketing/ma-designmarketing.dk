#!/usr/bin/env bash
set -euo pipefail

portal_root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
portal_php="${MA_PORTAL_PHP:-php}"
if ! command -v "$portal_php" >/dev/null 2>&1; then
  echo 'PHP mangler. Vælg din PHP-sti via MA_PORTAL_PHP.' >&2
  exit 1
fi
if [[ ! -f "$portal_root/config/config.php" ]]; then
  echo 'Opret config/config.php som beskrevet i README.' >&2
  exit 1
fi
"$portal_php" -r 'if(PHP_VERSION_ID<80100){fwrite(STDERR,"Brug PHP 8.1 eller nyere.\n");exit(1);} $c=require $argv[1]; if(rtrim($c["base_url"]??"","/")!=="http://localhost:8000"||($c["session_secure"]??true)!==false){fwrite(STDERR,"Lokal start kræver base_url=http://localhost:8000 og session_secure=false.\n");exit(1);}' "$portal_root/config/config.php"

mkdir -p "$portal_root/storage/logs"
portal_mail="$portal_root/storage/logs/local-mail.eml"
touch "$portal_mail"
chmod 600 "$portal_mail"
printf -v portal_sendmail '%q' "$portal_root/bin/local-mail-capture.sh"
echo 'Kundeportalen starter på http://localhost:8000/'
echo 'Testmails gemmes i storage/logs/local-mail.eml og sendes ikke til modtagerne.'
echo 'Hold dette vindue åbent. Stop med Ctrl+C.'
export MA_PORTAL_LOCAL_MAIL_FILE="$portal_mail"
exec "$portal_php" -d upload_max_filesize=25M -d post_max_size=64M -d opcache.enable=0 -d opcache.enable_cli=0 -d "sendmail_path=$portal_sendmail" -S localhost:8000 -t "$portal_root/public" "$portal_root/tests/server.php"
