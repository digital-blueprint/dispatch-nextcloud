# Dispatch in Nextcloud

These screenshots use fictional data. The browser test does not contact Keycloak or a real
Dispatch service, save admin settings, or submit delivery orders.

| View                                         | Screenshot                          |
| -------------------------------------------- | ----------------------------------- |
| Relay API and Keycloak administration        | [Settings](admin.webp)              |
| Create a dispatch order                      | [Create](create-request.webp)       |
| Choose attachments from Nextcloud or upload  | [File picker](file-picker.webp)     |
| View existing dispatch orders                | [List](show-requests.webp)          |
| Save documents to Nextcloud or download them | [Folder picker](folder-picker.webp) |

From the devenv shell, run `just screenshots` to regenerate the gallery or `just screenshot`
to refresh only the settings screenshot. Set `NEXTCLOUD_URL` if using a non-default port.
