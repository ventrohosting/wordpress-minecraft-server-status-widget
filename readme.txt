=== Ventro Server Status for Minecraft ===
Contributors: ventrohosting
Tags: minecraft, server status, widget, shortcode, gaming
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show whether your Minecraft Java server is online, how many players are on it, the version and the MOTD. Shortcode, widget and status badge.

== Description ==

Put the live status of your Minecraft Java Edition server on your website:

* **Shortcode** `[minecraft_status address="play.example.com"]`
* **Widget** for sidebars and footers
* Optional **status badge** image
* Online or offline, players, version, MOTD
* Results are cached for 5 minutes, so your visitors never wait for the server and the status service is not hit on every page view
* No account, no settings page, no tracking

Shortcode options:

* `address` (required): `play.example.com` or `play.example.com:25566`; SRV records are resolved
* `name`: display name, defaults to the address
* `motd`: `yes` or `no` (default yes)
* `badge`: `yes` shows the SVG badge instead of text
* `credit`: `yes` adds a small link "Server status by VentroHosting" (off by default)

This plugin is not an official Minecraft product and is not approved by or associated with Mojang or Microsoft.

= About VentroHosting =

VentroHosting (https://ventrohosting.com) rents game servers with a web control panel. More free Minecraft tools: https://ventrohosting.com/tools

= Third-party service =

This plugin asks the free Minecraft status API of VentroHosting for the status of the server address you configure. The service is run by the plugin author.

* What is sent: the server address you set, and (as with any web request) the IP address of your web server and the site URL in the User-Agent header. Visitor data is not sent.
* When: when a page with the shortcode or widget is viewed and no cached result (5 minutes) exists. The badge option loads an SVG image from the same service in the visitor's browser, so the visitor's IP address reaches ventrohosting.com in that case.
* Service: https://ventrohosting.com/api/tools/minecraft-status and https://ventrohosting.com/badge/
* Terms and privacy policy: https://ventrohosting.com/agb and https://ventrohosting.com/datenschutz

The API limits requests per source, so a very busy network of sites on one server may see "Status is currently unavailable" for short periods.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/` or install it from the Plugins screen.
2. Activate the plugin.
3. Add `[minecraft_status address="play.example.com"]` to a post or page, or add the "Minecraft Server Status" widget under Appearance > Widgets.

== Screenshots ==

1. The status box with players, version and MOTD.

== Frequently Asked Questions ==

= Does it work with Bedrock Edition? =

No. It checks Java Edition servers.

= Why does it say "Status is currently unavailable"? =

The status service could not be reached or the limit for your server was reached. The plugin retries after one minute.

= Is a link to the author shown? =

Only if you turn on the "credit" option. It is off by default.

== Changelog ==

= 1.0.0 =
* First release.
