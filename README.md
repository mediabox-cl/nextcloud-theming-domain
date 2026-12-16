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

## Thanks to

- Michael Epstein, the author of the original app.
- The **Nextcloud** community and developers.
