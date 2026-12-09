# Local Nextcloud

From the repository root, build the frontend and start the development container:

```sh
just install build up
```

Open <http://localhost:8086/index.php/apps/dispatch/> using `admin` / `admin`. Only runtime
directories are mounted, read-only, and the container exposes its port on loopback only. Sample
PDFs are added to the **Dispatch** folder in the admin user's files.

Use `docker/.env` to override the default port or Nextcloud image, or to configure a test
Relay API and Keycloak instance:

```dotenv
DISPATCH_NEXTCLOUD_PORT=8086
DISPATCH_NEXTCLOUD_IMAGE=nextcloud:35-apache
DISPATCH_ENTRY_POINT_URL=https://api.example.com
DISPATCH_KEYCLOAK_URL=https://auth.example.com
DISPATCH_KEYCLOAK_REALM=example
DISPATCH_KEYCLOAK_CLIENT_ID=dispatch-nextcloud
```

Nonempty service settings are reapplied on every start. Leave them unset to manage settings
from the [admin form](http://localhost:8086/index.php/settings/admin/dispatch).
After changing the base image, run `just --justfile docker/justfile build`, then `just upgrade`.

Run `just --justfile docker/justfile --list` for `occ`, logs, maintenance, shell access, and
SQLite backup/restore commands. `sqlite-up` starts the read-only SQLite inspector on port 8087.
The `reset` recipe deletes the development volume only after confirmation.

To sign locally, put the **Dispatch** App Store certificate and private key in
`docker/nextcloud/certificates/dispatch.crt` and `dispatch.key`, then run `just sign-app`
from the repository root. It uses the isolated CI signing container and writes the archive,
signature, and checksum to `build/`. It does not upload anything.
