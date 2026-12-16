/*!
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import { createAppConfig } from '@nextcloud/vite-config'

export default createAppConfig({
	admin: 'src/admin.ts',
}, {
	// The css folder is for the CSS files of the administrator, so put our CSS in the script
	inlineCSS: true,
	extractLicenseInformation: true,
})
