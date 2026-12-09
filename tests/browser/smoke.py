"""Exercise and optionally capture Dispatch in a local Nextcloud, without sending orders."""

import argparse
import base64
import json
import os
import re
import subprocess
import time
from pathlib import Path
from urllib.error import URLError
from urllib.parse import urlsplit
from urllib.request import urlopen

from playwright.sync_api import expect, sync_playwright


BASE = os.environ.get("NEXTCLOUD_URL", "http://localhost:8086").rstrip("/")
APP = f"{BASE}/index.php/apps/dispatch"
APP_DOCUMENT = re.compile(rf"^{re.escape(BASE)}/(?:index\.php/)?apps/dispatch/")
OUTPUT = Path(__file__).resolve().parents[2] / "docs" / "screenshots"


def wait_for_nextcloud():
    deadline = time.monotonic() + 180
    while time.monotonic() < deadline:
        try:
            with urlopen(f"{BASE}/status.php", timeout=5) as response:
                status = json.load(response)
        except (URLError, OSError, ValueError):
            time.sleep(2)
            continue
        if status.get("needsDbUpgrade"):
            raise RuntimeError("Nextcloud needs a database upgrade. Run `just upgrade`.")
        if status.get("installed") and not status.get("maintenance"):
            return
        time.sleep(2)
    raise RuntimeError(f"Nextcloud at {BASE} did not start within three minutes.")


def capture(page, name):
    OUTPUT.mkdir(parents=True, exist_ok=True)
    page.evaluate("document.fonts.ready")
    page.mouse.move(0, 0)
    png = page.screenshot(animations="disabled")
    output = OUTPUT / f"{name}.webp"
    subprocess.run(
        ["cwebp", "-quiet", "-q", "85", "-o", str(output), "--", "-"],
        input=png,
        check=True,
    )
    print(f"Saved {output.relative_to(OUTPUT.parents[1])}")


def mock_services(route):
    url = urlsplit(route.request.url)
    if not route.request.url.startswith(f"{BASE}/"):
        route.abort()
    elif APP_DOCUMENT.match(route.request.url) and route.request.resource_type == "document":
        response = route.fetch(max_redirects=0)
        config = base64.b64encode(json.dumps({
            "lang": "en",
            "entryPointUrl": BASE,
            "configured": True,
            "keycloak": None,
            "hiddenActivities": [],
        }).encode()).decode()
        body = re.sub(
            r'(id="initial-state-dispatch-config" value=")[^"]*',
            rf"\g<1>{config}",
            response.text(),
        )
        route.fulfill(response=response, body=body)
    elif route.request.url.startswith(f"{BASE}/dispatch/"):
        if route.request.method != "GET":
            route.fulfill(status=405)
            return
        if url.path.endswith("/dispatch/groups"):
            items = [{
                "@id": "/dispatch/groups/demo",
                "identifier": "demo",
                "name": "Example department",
                "accessRights": ["w", "rc", "rm"],
            }]
        elif url.path.endswith("/dispatch/requests"):
            items = [{
                "identifier": "smoke-order",
                "name": "Welcome packet",
                "referenceNumber": "DEMO-001",
                "dateCreated": "2026-11-10T10:00:00Z",
                "files": [{"name": "Welcome-packet.pdf"}],
                "recipients": [{"givenName": "Alex", "familyName": "Example"}],
            }]
        else:
            items = []
        route.fulfill(json={"hydra:member": items, "hydra:totalItems": len(items)})
    else:
        route.continue_()


def mock_login(shell):
    shell.evaluate("""shell => shell.sendSetPropertyEvent('auth', {
        'login-status': 'logged-in',
        token: 'not-a-real-token',
        person: {identifier: 'demo', roles: []},
    }, true)""")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    screenshots = parser.add_mutually_exclusive_group()
    screenshots.add_argument("--screenshots", action="store_true")
    screenshots.add_argument("--admin-screenshot", action="store_true")
    args = parser.parse_args()
    wait_for_nextcloud()

    with sync_playwright() as playwright:
        browser = playwright.chromium.launch(
            executable_path=os.environ.get("CHROMIUM_EXECUTABLE"),
        )
        page = browser.new_page(viewport={"width": 1440, "height": 960})
        page.set_default_timeout(10000)
        errors = []
        page.on("pageerror", lambda error: errors.append(error.stack or str(error)))
        page.goto(f"{BASE}/index.php/login?forceLanguage=en")
        page.locator("#user").fill(os.environ.get("NEXTCLOUD_USER", "admin"))
        page.locator("#password").fill(os.environ.get("NEXTCLOUD_PASSWORD", "admin"))
        page.locator('button[type="submit"], input[type="submit"]').click()
        page.wait_for_url(lambda url: "/login" not in url)

        page.goto(f"{BASE}/index.php/settings/admin/dispatch?forceLanguage=en")
        expect(page.locator("label[for='dispatch-activity-create-request']")).to_be_visible()
        expect(page.locator("label[for='dispatch-activity-show-requests']")).to_be_visible()
        if args.screenshots or args.admin_screenshot:
            for field, example in {
                "entry-point-url": "https://api.example.com",
                "keycloak-url": "https://login.example.com",
                "keycloak-realm": "example",
                "keycloak-client-id": "dispatch-nextcloud",
            }.items():
                page.locator(f"#dispatch-{field}").fill(example)
            page.evaluate("document.activeElement.blur(); window.scrollTo(0, 0)")
            capture(page, "admin")
        if args.admin_screenshot:
            browser.close()
            return

        page.route("**/*", mock_services)
        page.goto(f"{APP}/create-request?forceLanguage=en")
        shell = page.locator("dbp-dispatch-nextcloud-shell")
        create = shell.locator("dbp-create-request")
        expect(create).to_be_attached()
        mock_login(shell)
        create_button = create.get_by_role("button", name="Select Documents")
        expect(create_button).to_be_enabled()
        if args.screenshots:
            capture(page, "create-request")
        create_button.click()
        expect(page.get_by_role("button", name="Upload from device", exact=True)).to_be_visible()
        if args.screenshots:
            expect(page.get_by_text("Dispatch", exact=True).last).to_be_visible()
            capture(page, "file-picker")
        page.locator(".modal-wrapper").get_by_role("button", name="Close", exact=True).click()

        shell.get_by_role("link", name="Show dispatch orders").click()
        page.wait_for_url("**/apps/dispatch/show-requests")
        expect(shell.locator("dbp-show-requests")).to_be_attached()
        page.reload()
        expect(shell.locator("dbp-show-requests")).to_be_attached()
        with page.expect_response(re.compile(r"/dispatch/requests\?")) as listing:
            mock_login(shell)
        assert listing.value.ok
        expect(shell.get_by_text("Welcome packet", exact=True)).to_be_visible()
        if args.screenshots:
            capture(page, "show-requests")

        sink = shell.locator("dbp-show-requests #file-sink")
        sink.evaluate("""sink => {
            sink.files = [new File(['Example'], 'dispatch.txt', {type: 'text/plain'})];
        }""")
        expect(page.get_by_role("button", name="Download instead", exact=True)).to_be_visible()
        if args.screenshots:
            capture(page, "folder-picker")
        page.locator(".modal-wrapper").get_by_role("button", name="Close", exact=True).click()
        browser.close()
        assert not errors, errors
        print("Dispatch browser smoke test passed.")


if __name__ == "__main__":
    main()
