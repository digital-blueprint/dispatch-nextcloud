<?php

declare(strict_types=1);

/** @var \OCP\IL10N $l */
/** @var array $_ */
?>
<form id="dispatch-admin-form" class="dispatch-admin">
	<div class="section">
		<h2><?php p($l->t('Dispatch service')); ?></h2>
		<p class="settings-hint">
			<?php p($l->t('The Dispatch activities are available for all users at %s once the Dispatch API and the Keycloak login are configured.', [$_['appUrl']])); ?>
		</p>
		<div class="dispatch-admin__field">
			<label for="dispatch-entry-point-url"><?php p($l->t('Dispatch API URL')); ?></label>
			<input type="url" id="dispatch-entry-point-url" name="entryPointUrl" placeholder="https://api.example.com" autocomplete="off">
			<p class="dispatch-admin__hint"><?php p($l->t('URL of the Relay API server that provides the Dispatch API.')); ?></p>
		</div>
	</div>

	<div class="section">
		<h2><?php p($l->t('Login (Keycloak)')); ?></h2>
		<p class="settings-hint">
			<?php p($l->t('The Dispatch API is accessed with a Keycloak token. If your Nextcloud login uses the same Keycloak, the existing single sign-on session is reused and no additional login is needed.')); ?>
		</p>
		<div class="dispatch-admin__field">
			<label for="dispatch-keycloak-url"><?php p($l->t('Keycloak URL')); ?></label>
			<input type="url" id="dispatch-keycloak-url" name="keycloakUrl" placeholder="https://auth.example.com/auth" autocomplete="off">
		</div>
		<div class="dispatch-admin__field">
			<label for="dispatch-keycloak-realm"><?php p($l->t('Realm')); ?></label>
			<input type="text" id="dispatch-keycloak-realm" name="keycloakRealm" autocomplete="off">
		</div>
		<div class="dispatch-admin__field">
			<label for="dispatch-keycloak-client-id"><?php p($l->t('Client ID')); ?></label>
			<input type="text" id="dispatch-keycloak-client-id" name="keycloakClientId" autocomplete="off">
			<p class="dispatch-admin__hint">
				<?php p($l->t('The client needs to be a public client which allows the origin of this Nextcloud as web origin and the following redirect URIs:')); ?>
				<code><?php p($_['redirectUri']); ?></code>, <code><?php p($_['silentCheckSsoUrl']); ?></code>
			</p>
		</div>
	</div>

	<div class="section">
		<h2><?php p($l->t('Activities')); ?></h2>
		<fieldset class="dispatch-admin__field">
			<legend><?php p($l->t('Activities shown in the navigation')); ?></legend>
			<div id="dispatch-activities"></div>
		</fieldset>
	</div>

	<div class="section">
		<button type="submit" class="button primary"><?php p($l->t('Save')); ?></button>
	</div>
</form>
