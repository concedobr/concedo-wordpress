=== Concedo ===
Contributors: concedo
Tags: cookie banner, cookie consent, lgpd, gdpr, consent mode
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Cookie banner with prior blocking, Google Consent Mode v2 and consent records for the LGPD. Activate, paste the Concedo key and the banner goes live.

== Description ==

Concedo holds third-party scripts, pixels and iframes until the visitor answers the banner, sends the Google Consent Mode v2 signals and keeps each consent with the version of the text the person accepted.

This plugin prints the Concedo script as the first line of your site's head, with your key, without async and without defer. It is the same script the Concedo dashboard gives you to paste by hand; the difference is that you do not have to edit the theme.

The plugin is integrated with the WP Consent API (https://wordpress.org/plugins/wp-consent-api/). With that plugin active, Concedo declares itself compliant, sets the consent type to opt-in and passes the visitor's choice to wp_set_consent(), so Site Kit by Google and any other plugin that asks wp_has_consent() follow the banner. The WP Consent API plugin is recommended, not required: without it, Concedo works as before.

The banner runs on the Concedo service, so you need a Concedo account. The settings page has a "Create free account" button, and Concedo has a free plan. Plans and prices: https://www.concedo.com.br/precos

Colors, texts, categories and languages of the banner are set in the Concedo dashboard (https://www.concedo.com.br). The next visit to the site already sees the change.

== External services ==

This plugin connects your site to Concedo (https://www.concedo.com.br), the consent management service that runs the banner. Without a key saved in Settings › Concedo, the plugin adds nothing to your pages and contacts nothing.

With a key saved, every page of your site loads https://www.concedo.com.br/cmp/v1/loader.js, and the visitor's browser talks to www.concedo.com.br:

* On every page view, it downloads the script and the banner configuration of your key. As with any file served by another server, the request carries the visitor's IP address and user agent. Concedo does not store the IP address.
* When the visitor makes, changes or withdraws a choice, it sends the consent record: date and time, the categories accepted, the action, the version of the policy shown, the page address, the user agent, the requested and displayed language and the legal regime. The record identifies the visitor only by a hash of IP address, user agent and a salt that changes every day.
* While the visitor browses, it reports the scripts, iframes, requests and cookies found on the page, with cookies by name only (never the value), third parties by domain only, and the page address without the query string and with identifiers removed. This report has no visitor identifier. It also says whether the preferences icon covers something clickable in each corner of the screen.
* Once a day per browser, it sends a short health signal with your key and a status code: the banner was shown, a choice was already stored, the page had nothing to ask, or why it failed.

The WordPress admin pages of the plugin send nothing. The "Create free account" button opens https://www.concedo.com.br/cadastro in your browser with your site's domain in the address, so the sign-up starts with it.

Concedo terms of use (in Portuguese): https://www.concedo.com.br/legal/termos-de-uso
Concedo privacy policy (in Portuguese): https://www.concedo.com.br/legal/politica-de-privacidade
Data processing agreement, in which you are the controller and Concedo the processor (in Portuguese): https://www.concedo.com.br/legal/dpa

== Installation ==

1. Upload the zip in Plugins › Add New › Upload Plugin and activate.
2. In the Concedo dashboard, open "Implementação" (Implementation) and copy the "Chave do grupo" (group key). If you do not have an account yet, use the "Create free account" button in Settings › Concedo.
3. In Settings › Concedo, paste the key and save.
4. Clear the cache of the site, of the cache plugin and of the CDN.
5. In the Concedo dashboard, click "Verificar instalação" (verify installation).

If you already pasted the script by hand or through a header plugin, remove that copy and keep one path. The second copy is ignored with a warning in the browser console, and with two different keys the one that loads first wins.

== Frequently Asked Questions ==

= Does it work with cache and CDN? =

Yes. The script is a static, versioned file; what changes per visitor happens in the browser. Clear the cache once after saving the key.

= What if I use Google Tag Manager? =

Install through one path only. If all your tags go through GTM, the guide at https://www.concedo.com.br/guias/instalar-com-gtm shows the Custom HTML tag; in that case, do not activate this plugin.

= How does it work with Site Kit by Google and the WP Consent API? =

Install and activate the WP Consent API plugin. The Concedo script is printed at priority 0 of wp_head, so the denied Consent Mode default is set before the Google tag that Site Kit adds. When the visitor chooses, and on every later visit, the choice is passed to the WP Consent API: Necessary goes to functional, Statistics to statistics and statistics-anonymous, Marketing to marketing and Personalization to preferences. Before the choice, wp_has_consent() answers no for every category.

= Where is the consent data stored? =

At Concedo, linked to your account. The plugin stores nothing in WordPress besides the key, and uninstalling it deletes the key.

== Changelog ==

= 1.2.0 =
* Integration with the WP Consent API: registers as compliant, sets the consent type to opt-in and passes the banner's choice to wp_set_consent(), on the choice and on return visits.
* The consent cookie (concedo_consentimento) is listed through wp_add_cookie_info().

= 1.1.0 =
* Saves the group key (pg_…) that the Concedo dashboard shows in "Implementação". Version 1.0 only accepted the older site key (pk_…), which still works.
* "Create free account" button on the settings page, with the site's domain already filled in.
* Translation ready, with Brazilian Portuguese included.
* The script tag is printed with wp_print_script_tag(), still synchronous and first in the head.

= 1.0.1 =
* The script is loaded from www.concedo.com.br, where the banner and the API answer.

= 1.0.0 =
* First version: script on the first line of the head, key in Settings › Concedo.

== Upgrade Notice ==

= 1.2.0 =
Works with the WP Consent API, so Site Kit by Google follows the banner's choice.

= 1.1.0 =
Saves the group key that the Concedo dashboard now shows.
