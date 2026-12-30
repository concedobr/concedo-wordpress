# Concedo for WordPress

WordPress plugin for [Concedo](https://www.concedo.com.br), a consent management platform (CMP) built for the Brazilian LGPD.

The plugin loads the Concedo script as the first tag in `<head>`, so the Google Consent Mode v2 default (everything denied except `security_storage`) is set before any Google tag runs. The cookie banner, the blocking of known trackers and the consent record come from the Concedo script.

## WP Consent API

The plugin is integrated with the [WP Consent API](https://wordpress.org/plugins/wp-consent-api/):

- declares compatibility through the `wp_consent_api_registered_{plugin}` filter;
- sets the consent type to `optin` through the `wp_get_consent_type` filter;
- registers its own cookie with `wp_add_cookie_info`;
- calls `wp_set_consent( category, 'allow' | 'deny' )` in the browser whenever the visitor decides, and again on page load for returning visitors (`wp-consent-api.js`).

| Concedo category | WP Consent API category |
|---|---|
| Necessary | `functional` |
| Statistics | `statistics`, `statistics-anonymous` |
| Marketing | `marketing` |
| Personalization | `preferences` |

Plugins that read the WP Consent API, such as Site Kit by Google, follow the visitor's choice. Without the WP Consent API plugin installed, Concedo keeps working on its own.

## Install

1. In WordPress, open **Plugins → Add New**, search for **Concedo** and install it ([plugin page](https://wordpress.org/plugins/concedo/)). You can also copy this repository to `wp-content/plugins/concedo`.
2. Activate the plugin, open **Settings → Concedo** and click **Connect to Concedo** to sign in or create a free account. If your site has no HTTPS or runs in a subfolder, paste the group key from the Concedo dashboard instead.
3. Optional: install and activate the WP Consent API plugin.

## License

GPL-2.0-or-later. See `LICENSE`.
