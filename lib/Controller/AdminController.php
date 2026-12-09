<?php

declare(strict_types=1);

namespace OCA\Dispatch\Controller;

use InvalidArgumentException;
use OCA\Dispatch\AppInfo\Application;
use OCA\Dispatch\Service\ConfigService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IL10N;
use OCP\IRequest;

/**
 * Stores the admin settings, only accessible for admins
 */
class AdminController extends Controller {
	public function __construct(
		IRequest $request,
		private ConfigService $config,
		private IL10N $l10n,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	/**
	 * @param array<array-key, mixed> $hiddenActivities
	 */
	public function update(
		string $entryPointUrl = '',
		string $keycloakUrl = '',
		string $keycloakRealm = '',
		string $keycloakClientId = '',
		array $hiddenActivities = [],
	): JSONResponse {
		try {
			$this->config->updateSettings(
				$entryPointUrl,
				$keycloakUrl,
				$keycloakRealm,
				$keycloakClientId,
				$hiddenActivities,
			);
		} catch (InvalidArgumentException $e) {
			return new JSONResponse([
				'field' => $e->getMessage(),
				'message' => $this->getErrorMessage($e->getMessage()),
			], Http::STATUS_BAD_REQUEST);
		}

		return new JSONResponse($this->config->getSettings());
	}

	private function getErrorMessage(string $field): string {
		return match ($field) {
			'entryPointUrl' => $this->l10n->t('The Dispatch API URL is not a valid http(s) URL. Nothing was saved.'),
			'keycloakUrl' => $this->l10n->t('The Keycloak URL is not a valid http(s) URL. Nothing was saved.'),
			'keycloakRealm' => $this->l10n->t('The Keycloak realm contains invalid characters. Nothing was saved.'),
			'keycloakClientId' => $this->l10n->t('The Keycloak client ID contains invalid characters. Nothing was saved.'),
			'hiddenActivities' => $this->l10n->t('An activity identifier is invalid. Nothing was saved.'),
			default => $this->l10n->t('The settings are invalid. Nothing was saved.'),
		};
	}
}
