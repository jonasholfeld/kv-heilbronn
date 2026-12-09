#!/usr/bin/env bash
# Uploads the website to All-inkl via FTPS (lftp), into its own folder next
# to the old WordPress site. Only changed files are sent, so it can be run
# again after fixes.
#
#   scripts/upload-allinkl.sh --dry-run        show what would be uploaded
#   scripts/upload-allinkl.sh                  code only (no content/media)
#   scripts/upload-allinkl.sh --with-content   also content/, media/, site/accounts/
#   scripts/upload-allinkl.sh --env            also the mail .env (one level
#                                              above the website, outside the web root)
#
# The folder $TARGET must exist (create it in the KAS first).
# FTP credentials: ../live_website/.env (ftp_server, ftp_user, ftp_password).
# Mail credentials: ../.env (MAIL_*), the same file Kirby reads locally.
# Neither ends up in the web folder.

set -euo pipefail

cd "$(dirname "$0")/.."
WEB="$PWD"
ROOT="$(dirname "$WEB")"
FTP_ENV="$ROOT/live_website/.env"
MAIL_ENV="$ROOT/.env"
TARGET="/kunstverein-heilbronn-kirby"

DRY=""; CONTENT=0; ENVFILE=0
for arg in "$@"; do
    case "$arg" in
        --dry-run)      DRY="--dry-run" ;;
        --with-content) CONTENT=1 ;;
        --env)          ENVFILE=1 ;;
        *) echo "Unknown option: $arg" >&2; exit 1 ;;
    esac
done

# Reads KEY=value from a .env file without executing it
envval() {
    grep -E "^$2=" "$1" | head -1 | cut -d= -f2- | sed -E "s/^[\"']//; s/[\"']$//"
}

FTP_HOST="$(envval "$FTP_ENV" ftp_server)"
FTP_USER="$(envval "$FTP_ENV" ftp_user)"
export LFTP_PASSWORD="$(envval "$FTP_ENV" ftp_password)"
[ -n "$FTP_HOST" ] && [ -n "$FTP_USER" ] && [ -n "$LFTP_PASSWORD" ] \
    || { echo "FTP credentials missing in $FTP_ENV" >&2; exit 1; }

# The build must be current: the site loads assets/dist via the Vite manifest
if [ -z "$DRY" ]; then
    npm run build
fi

M="mirror --reverse --only-newer --no-perms --parallel=4 --verbose $DRY"

CMDS="
set ftp:ssl-force true
set ftp:ssl-protect-data true
set net:max-retries 3
cd $TARGET || exit 1
put index.php
put .htaccess
$M --delete kirby kirby
$M --delete vendor vendor
$M --delete --exclude-glob image-metadata-debug/ --exclude-glob '*.csv' assets assets
$M --delete --exclude-glob cache/ --exclude-glob sessions/ --exclude-glob accounts/ --exclude-glob .DS_Store site site
"
# put and mkdir ignore --dry-run, so they only run for real
if [ -z "$DRY" ]; then
    CMDS="$CMDS
mkdir -f site/cache
mkdir -f site/sessions
"
else
    CMDS="${CMDS//put index.php/}"; CMDS="${CMDS//put .htaccess/}"
fi

if [ "$CONTENT" = 1 ]; then
    CMDS="$CMDS
$M --exclude-glob .DS_Store content content
$M --exclude-glob .DS_Store media media
$M --exclude-glob .DS_Store site/accounts site/accounts
"
fi

if [ "$ENVFILE" = 1 ] && [ -z "$DRY" ]; then
    [ -f "$MAIL_ENV" ] || { echo "$MAIL_ENV missing" >&2; exit 1; }
    CMDS="$CMDS
put -O / $MAIL_ENV
chmod 600 /.env
"
fi

lftp --env-password -u "$FTP_USER" "$FTP_HOST" <<<"$CMDS
bye"
