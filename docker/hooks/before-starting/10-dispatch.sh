#!/bin/sh
set -eu

cd /var/www/html

if [ ! -f custom_apps/dispatch/js/dispatch-main.mjs ]; then
	echo "Dispatch frontend is not built. Run 'just install build' from the app directory."
fi

php occ app:enable dispatch
php occ app:disable firstrunwizard >/dev/null 2>&1 || true

set_config() {
	if [ -n "$2" ]; then
		php occ config:app:set dispatch "$1" --value="$2"
	fi
}

set_config entry_point_url "${DISPATCH_ENTRY_POINT_URL:-}"
set_config keycloak_url "${DISPATCH_KEYCLOAK_URL:-}"
set_config keycloak_realm "${DISPATCH_KEYCLOAK_REALM:-}"
set_config keycloak_client_id "${DISPATCH_KEYCLOAK_CLIENT_ID:-}"

# Give the local admin a few fictional PDFs for testing the file picker.
if [ ! -d data/admin/files/Dispatch ]; then
	mkdir -p data/admin/files/Dispatch
	cp /dispatch-sample-files/*.pdf data/admin/files/Dispatch/
	php occ files:scan --path=admin/files/Dispatch >/dev/null
fi
