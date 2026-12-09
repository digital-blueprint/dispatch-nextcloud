<?php

declare(strict_types=1);

namespace OCA\Dispatch\Service;

use InvalidArgumentException;
use OCA\Dispatch\AppInfo\Application;
use OCP\IAppConfig;

/**
 * Settings of the app, stored in the app config.
 *
 * All values are stored as strings, so they can also be set with
 * `occ config:app:set dispatch <key> --value=<value>`.
 */
class ConfigService {
	public const KEY_ENTRY_POINT_URL = 'entry_point_url';
	public const KEY_KEYCLOAK_URL = 'keycloak_url';
	public const KEY_KEYCLOAK_REALM = 'keycloak_realm';
	public const KEY_KEYCLOAK_CLIENT_ID = 'keycloak_client_id';
	public const KEY_HIDDEN_ACTIVITIES = 'hidden_activities';

	public function __construct(
		private IAppConfig $appConfig,
	) {
	}

	public function getEntryPointUrl(): string {
		return $this->getString(self::KEY_ENTRY_POINT_URL);
	}

	public function getKeycloakUrl(): string {
		return $this->getString(self::KEY_KEYCLOAK_URL);
	}

	public function getKeycloakRealm(): string {
		return $this->getString(self::KEY_KEYCLOAK_REALM);
	}

	public function getKeycloakClientId(): string {
		return $this->getString(self::KEY_KEYCLOAK_CLIENT_ID);
	}

	/**
	 * Routing names of the Dispatch activities that should not be shown
	 *
	 * @return list<string>
	 */
	public function getHiddenActivities(): array {
		return self::splitList($this->getString(self::KEY_HIDDEN_ACTIVITIES));
	}

	public function hasKeycloakConfig(): bool {
		return $this->getKeycloakUrl() !== ''
			&& $this->getKeycloakRealm() !== ''
			&& $this->getKeycloakClientId() !== '';
	}

	public function isConfigured(): bool {
		return $this->getEntryPointUrl() !== '' && $this->hasKeycloakConfig();
	}

	/**
	 * @return array{entryPointUrl: string, keycloakUrl: string, keycloakRealm: string, keycloakClientId: string, hiddenActivities: list<string>}
	 */
	public function getSettings(): array {
		return [
			'entryPointUrl' => $this->getEntryPointUrl(),
			'keycloakUrl' => $this->getKeycloakUrl(),
			'keycloakRealm' => $this->getKeycloakRealm(),
			'keycloakClientId' => $this->getKeycloakClientId(),
			'hiddenActivities' => $this->getHiddenActivities(),
		];
	}

	/**
	 * Validates and stores the settings. Nothing is stored if a value is invalid.
	 *
	 * @param array<array-key, mixed> $hiddenActivities
	 * @throws InvalidArgumentException with the name of the invalid setting as message
	 */
	public function updateSettings(
		string $entryPointUrl,
		string $keycloakUrl,
		string $keycloakRealm,
		string $keycloakClientId,
		array $hiddenActivities,
	): void {
		$values = [
			self::KEY_ENTRY_POINT_URL => self::normalizeUrl($entryPointUrl, 'entryPointUrl'),
			self::KEY_KEYCLOAK_URL => self::normalizeUrl($keycloakUrl, 'keycloakUrl'),
			self::KEY_KEYCLOAK_REALM => self::validateIdentifier($keycloakRealm, 'keycloakRealm'),
			self::KEY_KEYCLOAK_CLIENT_ID => self::validateIdentifier($keycloakClientId, 'keycloakClientId'),
			self::KEY_HIDDEN_ACTIVITIES => implode(',', self::normalizeActivities($hiddenActivities)),
		];

		foreach ($values as $key => $value) {
			$this->appConfig->setValueString(Application::APP_ID, $key, $value);
		}
	}

	/**
	 * Returns the origin (scheme, host and port) of a URL, or null if it is not a valid http(s) URL
	 */
	public static function getOrigin(string $url): ?string {
		$url = trim($url);
		if (filter_var($url, FILTER_VALIDATE_URL) === false) {
			return null;
		}
		$parts = parse_url($url);
		if ($parts === false || !isset($parts['scheme'], $parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
			return null;
		}
		$scheme = strtolower($parts['scheme']);
		if (!in_array($scheme, ['http', 'https'], true) || $parts['host'] === '') {
			return null;
		}
		$origin = $scheme . '://' . strtolower($parts['host']);
		if (isset($parts['port'])) {
			$origin .= ':' . $parts['port'];
		}
		return $origin;
	}

	private function getString(string $key, string $default = ''): string {
		return trim($this->appConfig->getValueString(Application::APP_ID, $key, $default));
	}

	/**
	 * @return list<string>
	 */
	private static function splitList(string $value): array {
		return array_values(array_filter(
			array_map('trim', explode(',', $value)),
			static fn (string $entry): bool => $entry !== '',
		));
	}

	private static function normalizeUrl(string $url, string $field): string {
		$url = trim($url);
		if ($url === '') {
			return '';
		}
		if (self::getOrigin($url) === null || strpbrk($url, '?#') !== false) {
			throw new InvalidArgumentException($field);
		}
		return rtrim($url, '/');
	}

	private static function validateIdentifier(string $value, string $field): string {
		$value = trim($value);
		if ($value !== '' && preg_match('/^[A-Za-z0-9._:\/-]+$/', $value) !== 1) {
			throw new InvalidArgumentException($field);
		}
		return $value;
	}

	/**
	 * @param array<array-key, mixed> $activities
	 * @return list<string>
	 */
	private static function normalizeActivities(array $activities): array {
		$normalized = [];
		foreach ($activities as $activity) {
			if (!is_string($activity)) {
				throw new InvalidArgumentException('hiddenActivities');
			}
			$activity = trim($activity);
			if ($activity === '') {
				continue;
			}
			if (preg_match('/^[a-z0-9-]+$/D', $activity) !== 1) {
				throw new InvalidArgumentException('hiddenActivities');
			}
			$normalized[] = $activity;
		}
		return array_values(array_unique($normalized));
	}
}
