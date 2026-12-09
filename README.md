# Dispatch for Nextcloud

[![Test](https://github.com/digital-blueprint/dispatch-nextcloud/actions/workflows/test.yml/badge.svg)](https://github.com/digital-blueprint/dispatch-nextcloud/actions/workflows/test.yml)

A Nextcloud app that embeds [digital blueprint Dispatch](https://github.com/digital-blueprint/dispatch-app)
for managing postal and electronic deliveries. It provides the **Create dispatch order** and
**Show dispatch orders** activities, with deep links, Nextcloud theming and notifications.
Attach PDFs from Nextcloud Files or your device, and save dispatch documents back to Nextcloud or
download them. The native pickers use the current Nextcloud session; no WebAppPassword app is needed.

![Dispatch orders in Nextcloud](docs/screenshots/show-requests.webp)

## Installation

Requires Nextcloud 32–35 and PHP 8.3 or newer. Run `just install package` from a source checkout, then extract
`build/dispatch.tar.gz` into the Nextcloud apps directory and enable `dispatch`:

```sh
tar -xzf build/dispatch.tar.gz -C /path/to/nextcloud/custom_apps
sudo -u www-data php /path/to/nextcloud/occ app:enable dispatch
```

Use your server's apps directory and web server user. The archive includes the built frontend;
Node.js and Composer are not needed on the server.

## Configuration

Go to **Administration settings → Dispatch**, or use `occ config:app:set dispatch <key> --value=<value>`.

| Key                  | Description                                                                        |
| -------------------- | ---------------------------------------------------------------------------------- |
| `entry_point_url`    | Base URL of the Relay API with the Dispatch bundle, e.g. `https://api.example.com` |
| `keycloak_url`       | Keycloak server URL, e.g. `https://auth.example.com/auth`                          |
| `keycloak_realm`     | Keycloak realm                                                                     |
| `keycloak_client_id` | Public Keycloak client ID                                                          |
| `hidden_activities`  | Optional comma-separated routes: `create-request`, `show-requests`                 |

Configure the Keycloak client as a public client with the Nextcloud origin as a web origin and
the redirect URIs shown in the admin form. If Nextcloud uses the same Keycloak session, the app
can reuse it. Use a Relay URL that exposes Dispatch endpoints at `/dispatch/` on that origin.
Relay must allow browser requests from the Nextcloud origin (CORS) and have the
[Dispatch bundle](https://github.com/digital-blueprint/relay-dispatch-bundle) configured.
Users still need appropriate Dispatch permissions in Relay; hiding an activity only changes the UI.

## Development

Use [devenv](https://devenv.sh/) and [direnv](https://direnv.net/) (`direnv allow`), or enter the
shell with `devenv shell`. It provides the pinned Node.js, PHP, Composer, Python/Playwright,
Chromium, formatters, and `just`. Docker Compose is required for the local Nextcloud, but not for
the build or unit tests.

```sh
just install     # Initialize external/toolkit and install locked npm/Composer dependencies
just build       # Build the frontend into js/
just up          # http://localhost:8086 (admin / admin; local only)
just watch       # Rebuild when frontend files change
just lint test   # Lint, translation checks, and PHP unit tests
just format     # Run the shared pre-commit formatting hooks
just browser-test # Nextcloud browser smoke test with mocked services
just vm-test    # NixOS VM tests against Nextcloud 32–35 (x86_64 Linux)
```

For local integration with a test Relay and Keycloak, set `DISPATCH_ENTRY_POINT_URL`,
`DISPATCH_KEYCLOAK_URL`, `DISPATCH_KEYCLOAK_REALM` and `DISPATCH_KEYCLOAK_CLIENT_ID` in
`docker/.env` before running `just up`, or use the admin form. Only set those variables if you
want Compose to reapply them on startup. See [Docker documentation](docker/README.md) for logs,
`occ`, maintenance, and database tools. `just term` opens the Zellij development layout.

See the [screenshot gallery](docs/screenshots/README.md). Run `just screenshots` to regenerate it
with fictional data, or `just screenshot` for the admin settings only. No dispatch orders are
submitted. Set `NEXTCLOUD_URL`, `NEXTCLOUD_USER`, and `NEXTCLOUD_PASSWORD` to override the local
browser test defaults.

The activities and their metadata come from `@digital-blueprint/dispatch-app` on npm.
Dispatch 1.5.1's legacy direct PDF.js dependency is aligned with the Toolkit PDF viewer's
version; the activities use PDF.js through the viewer, not through that direct dependency.
`src/activities.js` maps them into the shared `@dbp-toolkit/nextcloud` shell. The shell
handles Nextcloud navigation, Keycloak, WebDAV file dialogs, and toasts. The PHP app supplies
settings and the Content Security Policy. Edit `l10n/de.json`, then run `just l10n` to
regenerate Nextcloud's translations. The upstream activities support English and German.

## Releases

Successful pushes to `main` update the unsigned
[continuous preview](https://github.com/digital-blueprint/dispatch-nextcloud/releases/tag/continuous).
Download `dispatch-preview.tar.gz` rather than the GitHub source archive: the preview includes
the built frontend. It is not published to the Nextcloud App Store.

The app version is defined in `appinfo/info.xml` (CalVer `YY.M.patch`). Releases need a matching
section in `CHANGELOG.md`. Run `just release-check` to validate the inputs locally.

The [`release` workflow](.github/workflows/create_release.yml) signs and verifies the exact archive,
publishes it to GitHub Releases, then submits that archive to the Nextcloud App Store. Before
pushing to the `release` branch, register **Dispatch** in the App Store with its own app certificate
and configure the following GitHub environments:

| Environment          | Secrets                             |
| -------------------- | ----------------------------------- |
| `release-signing`    | `APP_PRIVATE_KEY`, `APP_PUBLIC_CRT` |
| `release-publishing` | `APPSTORE_TOKEN`                    |

Use `just sign-app` to sign locally without publishing; see [Docker documentation](docker/README.md).
