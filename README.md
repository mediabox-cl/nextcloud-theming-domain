<!--
  - SPDX-FileCopyrightText: 2024 Michael Epstein <mepstein@live.cl>
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->
# Domain Theming

Customizes the appearance of **Nextcloud** according to the trusted domain from which it is being accessed.

This is a fork of [mediabox-cl/nextcloud-theming-domain](https://github.com/mediabox-cl/nextcloud-theming-domain).

| | Supported |
|---|---|
| Nextcloud | 33 – 35 |
| PHP | 8.2 – 8.5 (Nextcloud 35 itself requires 8.3 or newer) |

## Installation

Clone this repository into an apps directory of your Nextcloud. The folder must be called `theming_domain`:

```bash
cd /var/www/nextcloud/apps/
git clone https://github.com/plages/nextcloud-theming-domain theming_domain
cd ..
sudo -u www-data php occ app:enable theming_domain
```

### Upgrading from 33.0.0 or older

- Your existing `config/theming.domain.config.php` keeps working. The app no longer creates this file for you on a new installation.
- Nextcloud no longer uses the variable `--image-background-default` that older versions of this README showed. Use `--image-background` instead.

## Configuration

Create the file `theming.domain.config.php` in the `config` directory of Nextcloud. The keys are the domains as listed in `trusted_domains` in `config.php`, including the port if there is one.

```php
<?php

$CONFIG = [
    'theming_domain' => [
        'cloud.example.com' => [
            'version' => 1,
            'variables' => [
                '--color-primary-element' => '#00679e',
                '--image-background' => "url('/apps/theming/img/background/tommy-chau-already.jpg')",
            ],
            'css' => '/example/style.css',
        ],
        'cloud.example.org' => [
            'version' => 355,
            // ...
        ],
    ],
];
```

All keys are optional:

| Key | Type | Description |
|---|---|---|
| `version` | integer or string | Version of the CSS. Browsers cache the CSS for a day, so change this after every change. |
| `variables` | array | CSS variables to override in `:root`. |
| `css` | string | Path to a CSS file, relative to the `css` folder of this app. |

The `css` folder is part of the app. If you replace the app folder to update, copy your CSS files over. `git pull` leaves them alone.

## Rotating wallpapers per domain

This needs the [Rotating Wallpapers](https://apps.nextcloud.com/apps/rotatingwallpapers) app (tested with version 1.1.0).

1. Upload all wallpapers in **Administration settings → Rotating Wallpapers**.
2. Go to **Administration settings → Theming → Wallpapers per domain** and choose a domain.
3. Choose what the domain shows:
   - **Use the settings of Rotating Wallpapers**: the default.
   - **Use a selection for this domain**: select the wallpapers, how often they change and optionally one wallpaper for guests and the login page.
   - **No wallpapers, use the background of the theme**: shows `--image-background` and `--color-background-plain` of the domain.

Good to know:

- Domains with a wildcard in `trusted_domains` are not listed. Add the full domain to `theming.domain.config.php` to configure its wallpapers.
- Everyone who knows the URL of a wallpaper can open it, on every domain. Do not use confidential images.
- The settings are kept when the app is disabled or removed. To delete them, run `occ config:app:delete theming_domain wallpapers`.

## Development

```bash
composer install
composer run cs:check
composer run psalm
composer run test:unit

npm ci
npm run lint
npm run typecheck
npm run build
```

The built script in `js` is part of the repository, so the app can be installed with `git clone`. Run the build on Linux or macOS: the license plugin of `@nextcloud/vite-config` 2.5.4 hangs on Windows.

## Thanks to

- Michael Epstein, the author of the original app.
- Ole Am, the author of Rotating Wallpapers.
- The **Nextcloud** community and developers.
