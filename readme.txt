=== Concedo – LGPD Cookie Banner (Aviso de Cookies) ===
Contributors: concedo
Tags: cookie banner, cookie consent, lgpd, consent mode, woocommerce
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Cookie banner in Portuguese for the Brazilian LGPD. Holds Google Analytics and Meta Pixel until the visitor chooses, with Google Consent Mode v2.

== Description ==

Concedo shows a cookie banner on your WordPress site or WooCommerce store and holds the analytics and advertising scripts it knows until the visitor chooses. It was made for the LGPD, the Brazilian data protection law, and the text is in Brazilian Portuguese: what sites in Brazil call an "aviso de cookies", a "banner de cookies" or "consentimento de cookies". Step by step: https://www.concedo.com.br/para/wordpress

= What it does =

* Shows Refuse with the same size and weight as Accept, and Customize on the first screen.
* Holds known trackers until the choice: Google Analytics, Google Ads, Meta Pixel, TikTok, Hotjar, Microsoft Clarity, LinkedIn and Pinterest. YouTube, Vimeo and Google Maps embeds in your posts also wait: the page leaves your server without their address, and the video opens after the visitor accepts.
* Sends the Google Consent Mode v2 signals before the Google tags.
* Keeps a record of each choice, with the date, the categories and the version of the text the person saw.
* Lets the visitor reopen the preferences and change or withdraw the choice.
* Works with the WP Consent API, so Site Kit by Google follows the banner.

= How it connects =

Install the plugin, click "Connect to Concedo" and confirm your domain. You do not edit the theme and do not copy code. You need a Concedo account. The free plan covers one site of up to 50 pages, with no limit on visits. What each plan includes: https://www.concedo.com.br/precos

= For WooCommerce =

The cart and session cookies are never blocked. Install the WP Consent API plugin as well: without it, WooCommerce can store the origin of the order in cookies even when the visitor refuses. After installing, place a test order with "Refuse" selected.

= What it does not do =

A script Concedo does not know keeps loading until you assign a category to it. Events your store sends from the server do not pass through the banner. No plugin can guarantee that a site complies with the law, and this one does not promise that.

== External services ==

This plugin connects your site to Concedo (https://www.concedo.com.br), the consent management service that runs the banner. Without a key saved in Settings › Concedo, the plugin adds nothing to your pages and contacts nothing.

With a key saved, every page loads https://www.concedo.com.br/cmp/v1/loader.js, and the visitor's browser talks to www.concedo.com.br:

* On every page view, it downloads the script and the banner configuration of your key. The request carries the visitor's IP address and user agent. Concedo does not store the IP address.
* When the visitor makes, changes or withdraws a choice, it sends the consent record: date and time, the categories accepted, the action, the version of the policy shown, the page address, the user agent, the requested and displayed language and the legal regime. The record identifies the visitor only by a hash of IP address, user agent and a salt that changes every day.
* While the visitor browses, it reports the scripts, iframes, requests and cookies found on the page: cookies by name only (never the value), third parties by domain only, and the page address without the query string and with identifiers removed. This report has no visitor identifier. It also says whether the preferences icon covers something clickable in each corner of the screen.
* Once a day per browser, it sends a health signal with your key and a status code: the banner was shown, a choice was already stored, the page had nothing to ask, or why it failed.

The banner shows "Protegido por Concedo" (protected by Concedo) in every plan.

The settings page makes no automatic requests to Concedo. Clicking "Connect to Concedo" opens https://www.concedo.com.br/entrar, and "Create free account" opens https://www.concedo.com.br/cadastro, both with the site domain and a temporary request ID. Concedo returns the public group key in the URL fragment, and WordPress saves it through its settings form only for the same pending request in this tab. The plugin keeps the request ID, timestamp and settings path in sessionStorage for one return within 15 minutes. It never asks for a Concedo password.

Terms of use (in Portuguese): https://www.concedo.com.br/legal/termos-de-uso
Privacy policy (in Portuguese): https://www.concedo.com.br/legal/politica-de-privacidade
Data processing agreement (in Portuguese): https://www.concedo.com.br/legal/dpa

== Installation ==

1. In Plugins › Add New, search for Concedo, click Install Now and then Activate.
2. In Settings › Concedo, click "Connect to Concedo" and sign in, or create a free account.
3. Check the domain and confirm. If WordPress asks, click Save Changes.
4. If you use a CDN or a cache at your hosting, clear it.
5. In the Concedo dashboard, click "Verificar instalação" (verify installation).

The button needs HTTPS, WordPress in the root of the domain and the site and admin on the same address. In any other case, copy the "Chave do grupo" (group key) from "Implementação" in Concedo and paste it in Settings › Concedo.

If you already pasted the script by hand or through a header plugin, remove that copy and keep one path.

== Frequently Asked Questions ==

= Is it free? =

The plugin is free. It uses the Concedo service, which has a free plan and paid plans: https://www.concedo.com.br/precos

= Does it make my site compliant with the LGPD? =

No plugin can guarantee that. Concedo handles one part: asking before optional cookies, respecting the answer and keeping the record. The privacy policy, the contracts and the way your company uses the data are up to you.

= Does it work with cache plugins? =

Yes. When you save, change or remove the key, the plugin clears the page cache of LiteSpeed Cache, WP Rocket, WP Fastest Cache, WP Super Cache, W3 Total Cache, WP-Optimize, Speed Optimizer and Breeze. Its script is marked so that LiteSpeed Cache, WP Rocket and Cloudflare Rocket Loader do not delay or combine it. In another optimization plugin, keep the Concedo script out of "delay", "defer" and "combine JavaScript": if it runs late, other tags can run before it.

= The banner does not appear. Is something wrong? =

The banner opens only on pages that use something the visitor has to choose about, such as Google Analytics, the Meta Pixel or a YouTube video. On a site without trackers it does not appear, and that is expected.

= What does the visitor see if the Concedo script does not load? =

An ad blocker or a network failure can stop it. The video then stays closed, with a link to open it on the site it comes from. The embed is written this way on WordPress 6.2 or newer. Older versions keep the original embed.

= What if I use Google Tag Manager? =

Install through one path only. If Concedo is a tag inside GTM, do not activate this plugin. Guide: https://www.concedo.com.br/guias/instalar-com-gtm

= How does it work with Site Kit by Google? =

Install and activate the WP Consent API plugin. Necessary maps to functional, Statistics to statistics and statistics-anonymous, Marketing to marketing and Personalization to preferences.

= What happens if I deactivate the plugin? =

The banner leaves the site and nothing is held anymore. The key stays saved if you activate it again. Uninstalling deletes the key.

= Where are the consent records? =

In your Concedo account. The plugin stores only the key in WordPress.

== Screenshots ==

1. The banner on a store. Refuse has the same size and weight as Accept.
2. The details: the visitor chooses category by category.
3. Settings › Concedo: connect without copying a key.
4. After connecting: the saved key and the button that verifies the installation.
5. The consent records in the Concedo dashboard.

== Changelog ==

= 1.3.3 =
* Embeds of YouTube, Vimeo, Google Maps and other known players leave the server without their address, so nothing is requested from them before the choice. If the Concedo script does not load, a link to the content appears.
* The settings page is in Portuguese on sites in Brazilian Portuguese.
* Saving, changing or removing the key clears the page cache of the most used cache plugins, and their options no longer delay the Concedo script.
* "Create free account" and "Connect to Concedo" bring you back to WordPress to finish the connection after you create your account.
* The settings page explains why a site without trackers shows no banner.
* The plugin page says the name Brazilian sites use, "aviso de cookies", and what the free plan covers.

= 1.3.1 =
* The name in the plugin list says what the plugin does. Nothing changes on the site.

= 1.3.0 =
* Connect from WordPress without copying the group key.

= 1.2.2 =
* Suspends old WP Consent API permissions while waiting for a valid choice.
