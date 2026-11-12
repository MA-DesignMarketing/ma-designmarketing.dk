#!/bin/sh
# Kun lokal test: modtag mail fra PHP og gem den privat uden afsendelse.
: "${MA_PORTAL_LOCAL_MAIL_FILE:?Start med bin/start-local.sh}"
cat >> "$MA_PORTAL_LOCAL_MAIL_FILE"
