#!/bin/sh
set -eu

cd "$(dirname "$0")/../.."
cert_dir=docker/nextcloud/certificates
test -s "$cert_dir/dispatch.key" && test -s "$cert_dir/dispatch.crt" || {
	echo "Put dispatch.key and dispatch.crt in $cert_dir before signing." >&2
	exit 1
}
APP_PRIVATE_KEY=$(cat "$cert_dir/dispatch.key") \
APP_PUBLIC_CRT=$(cat "$cert_dir/dispatch.crt") \
	exec sh scripts/ci-sign-app.sh
