#!/bin/bash
# Installs a fresh throwaway Mautic with the plugin mounted, runs the smoke test and sends real emails.
# Usage: e2e/run.sh <plugin directory> <bundle directory name>, Mautic image in MAUTIC_IMAGE.
set -o errexit -o nounset -o pipefail
e2e_dir="$(cd "$(dirname "$0")" && pwd)"
PLUGIN_SOURCE="$(cd "$1" && pwd)"
PLUGIN_DIR="$2"
MAUTIC_IMAGE="${MAUTIC_IMAGE:-mautic/mautic:v4-apache}"
MAUTIC_TAG="$(basename "$MAUTIC_IMAGE" | tr -c 'a-z0-9\n' '-')"
export PLUGIN_SOURCE PLUGIN_DIR MAUTIC_IMAGE MAUTIC_TAG
compose=(docker compose --project-directory "$e2e_dir" --file "$e2e_dir/compose.yaml")
in_mautic=("${compose[@]}" exec -T -u www-data -e PLUGIN_DIR="$PLUGIN_DIR" mautic)

cleanup() { "${compose[@]}" down --volumes --remove-orphans > /dev/null 2>&1; }
trap cleanup EXIT
cleanup

echo "=== $MAUTIC_IMAGE with $PLUGIN_SOURCE as plugins/$PLUGIN_DIR"
"${compose[@]}" up --detach --wait db mailpit > /dev/null 2>&1
"${compose[@]}" up --detach mautic > /dev/null 2>&1
# The image copies Mautic into its web root on first start, after a 10 s warning because the mounts make it non-empty.
for attempt in $(seq 1 90); do
    if "${compose[@]}" logs mautic 2>&1 | grep --quiet 'Starting mautic'; then
        break
    fi
    sleep 2
done
# Not mounted: the image's entrypoint changes the owner of this file and ends when it can not.
"${in_mautic[@]}" cp /e2e/local.php app/config/local.php
"${in_mautic[@]}" php bin/console mautic:install:data --force --env=prod > /dev/null
"${in_mautic[@]}" php bin/console cache:clear --env=prod > /dev/null
status=0
"${in_mautic[@]}" php /e2e/smoke.php || status=1
"${in_mautic[@]}" php /e2e/send.php || status=1
"${in_mautic[@]}" touch /tmp/e2e-batch
"${in_mautic[@]}" php bin/console cache:clear --env=prod > /dev/null
"${in_mautic[@]}" php /e2e/send-batch.php || status=1
exit "$status"
