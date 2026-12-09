import? ".shared/common.just"

default:
    @just --list

projectName := 'dispatch-nextcloud'
transferDir := env_var_or_default('DISPATCH_TRANSFER_DIR', `if [ -d "$HOME/NextcloudPrivate/Transfer" ]; then echo "$HOME/NextcloudPrivate/Transfer"; else echo "$HOME/Nextcloud/Transfer"; fi`)

# Install the pinned Toolkit and project dependencies
[group('dev')]
install:
    git submodule update --init -- external/toolkit
    npm ci
    composer install

[group('dev')]
build:
    npm run build

[group('dev')]
watch:
    npm run watch

[group('dev')]
up:
    just --justfile docker/justfile up

[group('dev')]
down:
    just --justfile docker/justfile down

[group('dev')]
logs:
    just --justfile docker/justfile logs

[group('dev')]
upgrade:
    just --justfile docker/justfile upgrade

[group('dev')]
upgrade-status:
    just --justfile docker/justfile upgrade-status

[group('dev')]
open-browser:
    just --justfile docker/justfile open-browser-app

[group('dev')]
term-run:
    zellij --layout term.kdl attach {{ projectName }} -c

[group('dev')]
term-kill:
    -zellij delete-session {{ projectName }} -f

[group('dev')]
term: term-kill term-run

# Refresh the pinned Dispatch npm release. Review the compatibility code and overrides before updating.
[group('dev')]
update-dispatch-app:
    npm install --save-exact @digital-blueprint/dispatch-app@latest
    npm ls @digital-blueprint/dispatch-app

# Capture activities, file dialogs and admin settings without real delivery services.
[group('dev')]
screenshots: build up
    python3 tests/browser/smoke.py --screenshots

# Capture only the admin settings.
[group('dev')]
screenshot: build up
    python3 tests/browser/smoke.py --admin-screenshot

[group('test')]
test:
    composer test

[group('test')]
browser-test: build up
    python3 tests/browser/smoke.py

[group('test')]
github-run-test:
    nix-shell -p act --run "act -W .github/workflows/test.yml"

[group('test')]
vm-test *args:
    nix build -L .#nixosTests.nextcloud-dispatch {{ args }}

[group('test')]
vm-test-interactive *args:
    nix build -L .#nixosTests.nextcloud-dispatch.driverInteractive {{ args }}
    ./result/bin/nixos-test-driver

[group('linter')]
lint:
    composer lint
    npm run check
    node scripts/l10n.mjs --check

[group('linter')]
fix:
    composer run cs:fix
    npm run fix

[group('l10n')]
l10n:
    node scripts/l10n.mjs

[group('l10n')]
l10n-check:
    node scripts/l10n.mjs --check

[group('release')]
release-check: build
    python3 -m unittest discover -s tests/release
    python3 scripts/check-release.py --require-build

[group('release')]
package: build
    python3 scripts/check-release.py --allow-unreleased --require-build
    mkdir -p build
    grep -Ev '^($|#)' release-files.txt | tar -czf build/dispatch.tar.gz --exclude='appinfo/signature.json' --exclude='*.map' --transform='s,^,dispatch/,' -T -

# Sign with local Dispatch app credentials, using the same isolated signer as CI.
[group('release')]
sign-app: build
    just --justfile docker/justfile sign-app

[group('patch')]
git-apply-patch:
    git apply "{{ transferDir }}/{{ projectName }}.patch"

[group('patch')]
git-create-patch:
    git diff --no-ext-diff --staged --binary > "{{ transferDir }}/{{ projectName }}.patch"
