#!/bin/sh
set -eu

case "${1:-}" in
fetch)
	# VACUUM INTO produces a consistent snapshot without copying a running database's WAL.
	umask 077
	snapshot=$(mktemp ./nextcloud.db.XXXXXX)
	trap 'rm -f "$snapshot"' EXIT
	docker compose exec -T --user www-data app php -r '
		$file = tempnam(sys_get_temp_dir(), "dispatch-backup-");
		try {
			$db = new PDO("sqlite:/var/www/html/data/nextcloud.db");
			$db->exec("VACUUM INTO " . $db->quote($file));
			readfile($file);
		} finally {
			unlink($file);
		}
	' >"$snapshot"
	test -s "$snapshot"
	mv "$snapshot" nextcloud.db
	echo "Saved docker/nextcloud.db"
	;;
restore)
	source=${2:?Path to SQLite backup is required}
	test -s "$source"
	docker compose stop app
	docker compose run --rm -T --no-deps --user root --entrypoint sh app -ceu '
		cd /var/www/html/data
		test -s nextcloud.db
		incoming=$(mktemp .nextcloud-restore.XXXXXX)
		trap "rm -f \"$incoming\"" EXIT
		cat >"$incoming"
		php -r '\''
			$db = new PDO("sqlite:" . $argv[1]);
			exit($db->query("PRAGMA quick_check")->fetchColumn() === "ok"
				&& $db->query("SELECT COUNT(*) FROM oc_appconfig")->fetchColumn() > 0 ? 0 : 1);
		'\'' "$incoming"
		backup=$(mktemp -d .nextcloud-backup.XXXXXX)
		cp -p nextcloud.db "$backup/"
		for file in nextcloud.db-wal nextcloud.db-shm; do
			if [ -e "$file" ]; then
				mv "$file" "$backup/"
			fi
		done
		chown www-data:www-data "$incoming"
		mv "$incoming" nextcloud.db
		echo "Previous database is in data/$backup"
	' <"$source"
	docker compose up -d app
	;;
*)
	echo "Usage: $0 fetch | restore path/to/nextcloud.db" >&2
	exit 2
	;;
esac
