# CodeIgniter 4 Framework

## What is CodeIgniter?

CodeIgniter is a PHP full-stack web framework that is light, fast, flexible and secure.
More information can be found at the [official site](https://codeigniter.com).

This repository holds the distributable version of the framework.
It has been built from the
[development repository](https://github.com/codeigniter4/CodeIgniter4).

More information about the plans for version 4 can be found in [CodeIgniter 4](https://forum.codeigniter.com/forumdisplay.php?fid=28) on the forums.

You can read the [user guide](https://codeigniter.com/user_guide/)
corresponding to the latest version of the framework.

## Important Change with index.php

`index.php` is no longer in the root of the project! It has been moved inside the *public* folder,
for better security and separation of components.

This means that you should configure your web server to "point" to your project's *public* folder, and
not to the project root. A better practice would be to configure a virtual host to point there. A poor practice would be to point your web server to the project root and expect to enter *public/...*, as the rest of your logic and the
framework are exposed.

**Please** read the user guide for a better explanation of how CI4 works!

## Repository Management

We use GitHub issues, in our main repository, to track **BUGS** and to track approved **DEVELOPMENT** work packages.
We use our [forum](http://forum.codeigniter.com) to provide SUPPORT and to discuss
FEATURE REQUESTS.

This repository is a "distribution" one, built by our release preparation script.
Problems with it can be raised on our forum, or as issues in the main repository.

## Contributing

We welcome contributions from the community.

Please read the [*Contributing to CodeIgniter*](https://github.com/codeigniter4/CodeIgniter4/blob/develop/CONTRIBUTING.md) section in the development repository.

## Server Requirements

PHP version 8.2 or higher is required, with the following extensions installed:

- [intl](http://php.net/manual/en/intl.requirements.php)
- [mbstring](http://php.net/manual/en/mbstring.installation.php)

> [!WARNING]
> - The end of life date for PHP 7.4 was November 28, 2022.
> - The end of life date for PHP 8.0 was November 26, 2023.
> - The end of life date for PHP 8.1 was December 31, 2025.
> - If you are still using below PHP 8.2, you should upgrade immediately.
> - The end of life date for PHP 8.2 will be December 31, 2026.

Additionally, make sure that the following extensions are enabled in your PHP:

- json (enabled by default - don't turn it off)
- [mysqlnd](http://php.net/manual/en/mysqlnd.install.php) if you plan to use MySQL
- [libcurl](http://php.net/manual/en/curl.requirements.php) if you plan to use the HTTP\CURLRequest library




# AjobMart PWA + Play Store setup

## 1. Copy files
Copy everything in `public/` into your live web root (the folder that serves https://ajobmart.com/).
Result must work at:
- https://ajobmart.com/manifest.webmanifest
- https://ajobmart.com/sw.js
- https://ajobmart.com/offline.html
- https://ajobmart.com/.well-known/assetlinks.json
- https://ajobmart.com/icons/icon-192.png, icon-512.png, maskable-512.png  (you create these from your logo)

Note: your pages reference /public/assets/..., so check whether your real web root is the project folder or /public.
These files must be reachable at the domain ROOT, not under /public/ or /ajobmartnew/.

## 2. Edit
- manifest.webmanifest: theme_color, shortcut URLs (/orders etc.) to match your real routes.
- sw.js: BYPASS list must contain your real cart/checkout/login/account/payment URLs.
- head-snippet.html: paste into your layout.
- htaccess-additions.txt: merge into .htaccess (Apache). On nginx, ask me for the equivalent.

## 3. Icons
Make PNGs from your logo: 192x192, 512x512, and a maskable 512x512 (logo inside the centre 80%, full-bleed background).

## 4. Verify (Chrome on desktop)
DevTools > Application > Manifest (no errors, installable) and Service Workers (activated).
Lighthouse > PWA / Best Practices.

## 5. Build the app
Go to https://www.pwabuilder.com, enter https://ajobmart.com, Package for Android (Google Play).
Package ID: com.ajobmart.app (or your own; it must match assetlinks.json). Download the .aab.

## 6. Play Console
Create app > upload .aab to Internal testing > Setup > App signing > copy the SHA-256 of the
"App signing key certificate" > paste into .well-known/assetlinks.json > redeploy.
Install from Internal testing: no browser address bar = verified.
Then Closed testing (12 testers x 14 days for new personal accounts) > Production.

## Policy checklist before submitting
Privacy Policy URL, account deletion URL, Data safety form, content rating, store icon 512x512,
feature graphic 1024x500, 2-8 phone screenshots.
