# Agent Documentation

- Frontend: `src/` bundles the published Dispatch activities and the shared Toolkit Nextcloud shell
  into `js/` with Rolldown. `js/` is not committed.
- `external/toolkit` supplies the pinned Nextcloud shell and file-dialog implementation.
  Initialize it before installing dependencies (`just install`).
- Backend: `lib/` in the `OCA\Dispatch` namespace, with PHP templates in `templates/`.
- Translations: edit `l10n/de.json`, then run `just l10n`.
- Use `devenv shell` (or direnv) for the pinned dev environment and shared formatting hooks.
- Checks: `just lint`, `just test`, `just browser-test`, `just vm-test`, `just release-check`.
- `just up` runs a local Nextcloud. `just screenshots` refreshes the mocked screenshot gallery.
- Release version: update `appinfo/info.xml` and `CHANGELOG.md` together.
  `release-files.txt` controls what previews, signed releases, and `just package` include.
