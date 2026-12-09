<?php

declare(strict_types=1);

namespace OCA\Dispatch\Tests\Unit\Service;

use InvalidArgumentException;
use OCA\Dispatch\Service\ConfigService;
use OCP\IAppConfig;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ConfigServiceTest extends TestCase {
	/** @var array<string, string> */
	private array $values = [];
	private IAppConfig&MockObject $appConfig;
	private ConfigService $service;

	protected function setUp(): void {
		$this->appConfig = $this->createMock(IAppConfig::class);
		$this->appConfig->method('getValueString')->willReturnCallback(
			fn (string $app, string $key, string $default = ''): string => $this->values[$key] ?? $default,
		);
		$this->appConfig->method('setValueString')->willReturnCallback(
			function (string $app, string $key, string $value): bool {
				$this->assertSame('dispatch', $app);
				$this->values[$key] = $value;
				return true;
			},
		);
		$this->service = new ConfigService($this->appConfig);
	}

	public function testDefaults(): void {
		$this->assertSame('', $this->service->getEntryPointUrl());
		$this->assertSame([], $this->service->getHiddenActivities());
		$this->assertFalse($this->service->hasKeycloakConfig());
		$this->assertFalse($this->service->isConfigured());
	}

	public function testUpdateSettingsNormalizesValues(): void {
		$this->service->updateSettings(
			' https://api.example.com/ ',
			'https://auth.example.com/auth/',
			'my-realm',
			'dispatch-nextcloud',
			['show-requests', '', ' show-requests '],
		);

		$this->assertSame('https://api.example.com', $this->service->getEntryPointUrl());
		$this->assertSame('https://auth.example.com/auth', $this->service->getKeycloakUrl());
		$this->assertSame('my-realm', $this->service->getKeycloakRealm());
		$this->assertSame('dispatch-nextcloud', $this->service->getKeycloakClientId());
		$this->assertSame(['show-requests'], $this->service->getHiddenActivities());
		$this->assertTrue($this->service->isConfigured());
		$this->assertSame([
			'entryPointUrl' => 'https://api.example.com',
			'keycloakUrl' => 'https://auth.example.com/auth',
			'keycloakRealm' => 'my-realm',
			'keycloakClientId' => 'dispatch-nextcloud',
			'hiddenActivities' => ['show-requests'],
		], $this->service->getSettings());
	}

	public function testHiddenActivitiesCanBeSetWithOccAndCleared(): void {
		$this->values[ConfigService::KEY_HIDDEN_ACTIVITIES] = 'create-request, show-requests';
		$this->assertSame(['create-request', 'show-requests'], $this->service->getHiddenActivities());

		$this->service->updateSettings('', '', '', '', []);
		$this->assertSame('', $this->values[ConfigService::KEY_HIDDEN_ACTIVITIES]);
	}

	/**
	 * @return array<string, array{0: array<int, mixed>, 1: string}>
	 */
	public static function invalidSettingsProvider(): array {
		return [
			'entry point without scheme' => [['api.example.com', '', '', '', []], 'entryPointUrl'],
			'entry point with javascript scheme' => [['javascript:alert(1)', '', '', '', []], 'entryPointUrl'],
			'entry point with query' => [['https://api.example.com/?q=1', '', '', '', []], 'entryPointUrl'],
			'keycloak with ftp scheme' => [['', 'ftp://auth.example.com', '', '', []], 'keycloakUrl'],
			'realm with spaces' => [['', '', 'my realm', '', []], 'keycloakRealm'],
			'client id with quotes' => [['', '', '', 'client"id', []], 'keycloakClientId'],
			'invalid activity' => [['', '', '', '', ['<script>']], 'hiddenActivities'],
			'non-string activity' => [['', '', '', '', [['show-requests']]], 'hiddenActivities'],
		];
	}

	/**
	 * @param array<int, mixed> $arguments
	 */
	#[DataProvider('invalidSettingsProvider')]
	public function testInvalidSettingsAreRejectedWithoutStoringAnything(array $arguments, string $field): void {
		try {
			$this->service->updateSettings(...$arguments);
			$this->fail('Expected an InvalidArgumentException');
		} catch (InvalidArgumentException $e) {
			$this->assertSame($field, $e->getMessage());
		}
		$this->assertSame([], $this->values);
	}

	/**
	 * @return array<string, array{0: string, 1: ?string}>
	 */
	public static function originProvider(): array {
		return [
			'https' => ['https://api.example.com/some/path?query', 'https://api.example.com'],
			'port' => ['http://localhost:8000/', 'http://localhost:8000'],
			'upper case' => ['HTTPS://API.Example.com', 'https://api.example.com'],
			'no scheme' => ['api.example.com', null],
			'other scheme' => ['ftp://api.example.com', null],
			'credentials' => ['https://user:password@api.example.com', null],
			'invalid host' => ['https://not a host.invalid', null],
			'empty' => ['', null],
		];
	}

	#[DataProvider('originProvider')]
	public function testGetOrigin(string $url, ?string $expected): void {
		$this->assertSame($expected, ConfigService::getOrigin($url));
	}
}
