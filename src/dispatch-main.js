import '@webcomponents/scoped-custom-element-registry';
import '@dbp-toolkit/nextcloud/style.css';
import {mountNextcloudApp} from '@dbp-toolkit/nextcloud';
import {loadState} from '@nextcloud/initial-state';
import {generateFilePath} from '@nextcloud/router';
import {mdiEmailFastOutline} from '@mdi/js';
import {activities} from './activities.js';
import {APP_ID, t} from './nextcloud.js';

/** @type {Parameters<typeof mountNextcloudApp>[0]['config']} */
const config = loadState(APP_ID, 'config');

void mountNextcloudApp({
    appId: APP_ID,
    shellTag: 'dbp-dispatch-nextcloud-shell',
    config,
    activities,
    fileDialogs: true,
    notifications: true,
    silentCheckSsoUrl: generateFilePath(APP_ID, 'js', 'silent-check-sso.html'),
    labels: {
        activities: t('Dispatch activities'),
        loggedIn: t('Logged in to the Dispatch service'),
        login: t('Log in to the Dispatch service'),
        notConfigured: t('Dispatch is not configured yet'),
        setupInstructions: t(
            'An administrator needs to configure the Dispatch API and the login (Keycloak) settings first.',
        ),
        openSettings: t('Open the Dispatch settings'),
    },
    icon: mdiEmailFastOutline,
});
