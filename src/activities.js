import {mdiEmailFastOutline, mdiFormatListBulleted} from '@mdi/js';
import {css} from 'lit';
import createMetadata from '@digital-blueprint/dispatch-app/src/dbp-create-request.metadata.json';
import showMetadata from '@digital-blueprint/dispatch-app/src/dbp-show-requests.metadata.json';

// Dispatch 1.5.1 still uses MicroModal. Current Toolkit styles no longer hide its closed dialogs.
const legacyModalStyles = css`
    .micromodal-slide[aria-hidden='true'] {
        display: none;
    }
`;

/**
 * @param {string} tag
 * @param {() => Promise<unknown>} load
 * @param {string} groupHandler
 */
function loadDispatchActivity(tag, load, groupHandler) {
    return async () => {
        await load();
        /** @typedef {(event: Event) => Promise<unknown>} GroupHandler */
        /** @typedef {typeof import('lit').LitElement & {prototype: Record<string, GroupHandler>}} ActivityClass */
        const element = /** @type {ActivityClass | undefined} */ (customElements.get(tag));
        if (element && !element.elementStyles.includes(legacyModalStyles)) {
            element.elementStyles.push(legacyModalStyles);
            // The selector can emit a change before it has resolved the saved group.
            // Dispatch 1.5.1 assumes that every change contains a group object.
            const selectGroup = element.prototype[groupHandler];
            element.prototype[groupHandler] = function (event) {
                if (
                    /** @type {EventTarget & {valueObject?: unknown}} */ (event.target)?.valueObject
                ) {
                    return selectGroup.call(this, event);
                }
                return Promise.resolve();
            };
        }
    };
}

export const activities = [
    {
        metadata: createMetadata,
        icon: mdiEmailFastOutline,
        load: loadDispatchActivity(
            createMetadata.element,
            () => import('@digital-blueprint/dispatch-app/src/dbp-create-request.js'),
            'processSelectedSender',
        ),
    },
    {
        metadata: showMetadata,
        icon: mdiFormatListBulleted,
        load: loadDispatchActivity(
            showMetadata.element,
            () => import('@digital-blueprint/dispatch-app/src/dbp-show-requests.js'),
            'processSelectedOrganization',
        ),
    },
];
