#!/usr/bin/env bash
set -euo pipefail
site_root="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
site_php="${MA_WEBSITE_PHP:-php}"
"$site_php" -r '$c=require $argv[1]; if(($c["portal_url"]??"")!=="http://localhost:8000"||($c["mail_mode"]??"")!=="log"){fwrite(STDERR,"Lokal start kræver portal_url=http://localhost:8000 og mail_mode=log.\n");exit(1);}' "$site_root/config/forespoergsel-config.php"
mkdir -p "$site_root/storage/logs"
echo 'Hjemmesiden starter på http://localhost:8001/social-media-management.php'
echo 'Fallbackmails logges lokalt i storage/logs/website-mail.eml.'
exec "$site_php" -d opcache.enable=0 -d opcache.enable_cli=0 -S localhost:8001 -t "$site_root" "$site_root/tests/website-router.php"
