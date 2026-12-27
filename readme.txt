=== cerez.io Cookie Consent ===
Contributors: cerezio
Tags: cookie banner, cookie consent, consent mode, kvkk, gdpr
Requires at least: 5.7
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adds the cerez.io cookie banner with one site key. Sends Google Consent Mode v2 signals and holds back known script-added trackers until consent.

== Description ==

This plugin connects your WordPress site to your cerez.io account. You enter one site key; the plugin prints the cerez.io installation code first within `wp_head` of every public page. Everything else is managed in the cerez.io dashboard.

What cerez.io does for your site:

* Shows the cookie banner and records each visitor's consent.
* Holds back known trackers that are added with JavaScript, such as Google Tag Manager's standard code and the Meta Pixel, until the visitor consents to their category. Tracking tags written into the page as `<script src>` need to be marked (see Installation).
* Sends Google Consent Mode v2 default and update signals.
* Scans your site and lists the providers that run before the visitor consents.
* Shows the banner in Turkish, English, German and more languages.

The plugin itself has two settings: the site key and the banner language. It stores nothing else and loads no remote files in the WordPress admin.

If your site also uses cerez.io Accessibility, the same installation code shows the accessibility widget during the trial and on a paid Accessibility plan.

cerez.io output is a technical measurement and a technical tool. It is not a declaration of compliance or legal advice. Please review your obligations with your legal advisor.

= A cerez.io account is required =

Every new cerez.io account gets a 14-day free trial for Cookies, Accessibility and SEO. After the trial the basic cookie banner stays live for free; the cookie dashboard and the advanced banner features need a paid plan. Prices are shown before you start: https://cerez.io/en/pricing

== External services ==

This plugin loads the cerez.io consent script on your public pages. It is required for the banner to work.

* What is loaded: `https://cerez.io/sdk/loader.js` and, through it, the banner configuration and texts for your site key from cerez.io.
* When: on every public page view once a site key is saved. Nothing is loaded in the WordPress admin, on activation or while the site key is empty.
* What is sent:
  * On every page view: the site key and the page path (page view count).
  * When the visitor makes or changes a choice: a consent session request with the site key and a random visitor identifier, then the consent record. The record holds the accepted or rejected categories, the visitor identifier, the banner language and variant, the user agent, the device type and the time zone; if your site passes one, also your own user identifier.
  * If a regional rule is turned on for your site: a country lookup, once per browser session.
  * If your site uses the cerez.io accessibility widget: the widget's own requests, including a page view count with the page path.
  * Standard request data (IP address, browser) reaches cerez.io servers with every request; consent records store the IP only as a hash.
* Service provider: cerez.io. Terms of use: https://cerez.io/en/legal/terms . Privacy policy: https://cerez.io/en/legal/privacy-policy .

== Installation ==

1. In Plugins > Add New, search for "cerez.io", then install and activate the plugin.
2. Go to Settings > cerez.io.
3. Paste the site key from the Installation Code page of the cerez.io dashboard.
4. Choose the banner language or keep "Automatic (dashboard setting)", then save.

Mark tracking tags that are written into the page as `<script src>` with `type="text/plain"` and a cerez.io category (for example `data-cb-category="analytics"`), as described in the cerez.io installation guide. The browser requests such tags before any script runs, so only this marking holds them back. The same applies to scripts that your theme prints before `wp_head`.

== Frequently Asked Questions ==

= Where do I find the site key? =

In the cerez.io dashboard, on the Installation Code page of your site.

= Can I change the banner design from WordPress? =

No. Design, texts and categories are managed in the cerez.io dashboard, so they stay the same on every platform.

= Does it work with Google Tag Manager? =

Yes. The plugin prints the installation code at the earliest position of `wp_head`, so it runs before a Google Tag Manager code that your theme or another plugin adds later in the head. The Consent Mode v2 default is then the first entry in the dataLayer. With Google Tag Manager's standard code, GTM and the Google tags inside it load after the visitor accepts analytics cookies. Code printed before `wp_head`, or by another plugin at the same earliest position, is an exception (see Installation). The Installation Doctor in the cerez.io dashboard shows whether a script runs before the installation code.

= Does the plugin slow my site down? =

The installation code is a small script printed first within wp_head, without async or defer, so that consent rules run before other scripts. The banner itself is loaded by the installation code.

= Does the banner show a cerez.io logo? =

Yes, by default. On a paid cookie plan you can hide it in the banner settings of the cerez.io dashboard.

= I installed the plugin from a ZIP downloaded from the cerez.io dashboard. What should I do? =

Install and activate this plugin from WordPress.org, check your site key under Settings > cerez.io, then deactivate and delete the old plugin. If the site key field is empty, paste your site key again. Do not keep both plugins active.

= Does this make my site compliant? =

No tool can promise that. cerez.io shows the banner, records consent and measures which providers run before consent. Whether your site meets KVKK, GDPR or other rules is a legal question for you and your legal advisor.

= What happens when I delete the plugin? =

The plugin option (site key and banner language) is removed. Your cerez.io account and its records are not affected; manage them in the cerez.io dashboard.

== Screenshots ==

1. Settings > cerez.io: the site key and the banner language.
2. The cerez.io cookie banner on a WordPress site. The accessibility widget button appears when the site uses cerez.io Accessibility.

== Changelog ==

= 1.3.0 =
* Plugin renamed for WordPress.org: slug and text domain are now cerez-io-cookie-consent.
* Settings saved by earlier versions are kept.

= 1.2.0 =
* Settings reduced to the site key and the banner language. The server address is no longer a setting (default https://cerez.io; the CEREZIO_HOST constant in wp-config.php changes it for local testing).
* The installation code is printed with wp_print_script_tag, still first in wp_head and synchronous.
* Uninstalling removes the plugin option.
* Turkish translation.

= 1.1.0 =
* Synchronous installation code (sdk/loader.js) at the top of wp_head, without async or defer.
* Fix: the site key was not passed to the SDK.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.3.0 =
First release on WordPress.org. Your saved site key and banner language are kept.
