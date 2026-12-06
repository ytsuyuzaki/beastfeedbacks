=== BeastFeedbacks ===
Contributors:      ytsuyuzaki
Tags:              block, feedback, form
Requires PHP:      8.1
Requires at least: 6.8
Tested up to:      7.2
Stable tag:        0.1.7
License:           GPL-2.0-or-later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html
Donate link:       https://buy.stripe.com/dRm6oHc9Fcl196Q6Ik2B201

Provides a block-editor form for receiving powerful user feedback.

== Description ==

Provides a way to get actionable user feedback on your website.

- Survey Form
- Like button
- Choice voting

These features are visible in the block editor.
The executed content can be checked on the WordPress management screen, and is saved along with the URL, date and time, IP address, etc.
Registration contents can be exported as csv, so you can tally them up as you like.

== Source Code ==
Development takes place on GitHub.
You can view the repository here:
https://github.com/ytsuyuzaki/beastfeedbacks

== Installation ==

This section describes how to install the plugin and get it working.

e.g.

1. Upload the plugin files to the `/wp-content/plugins/beastfeedbacks` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress

If you are a developer, you can create a plugin zip file from a git repository.

	git clone git@github.com:ytsuyuzaki/beastfeedbacks.git
	cd beastfeedbacks
	npm install
	npm run build
	npm run plugin-zip

== Frequently Asked Questions ==

= I want to update the translation file =

You can help translate WordPress to your language by logging in to the translation platform with your WordPress.org account and suggesting translations (more details).
https://make.wordpress.org/polyglots/handbook/translating/how-to-translate/

= What does this plugin solve? =

Provide all ways to get user feedback on your project.
For example, by installing a "Like" button, you can visualize how helpful your content is to users.
For example, by setting up a survey, you can check whether the value to your customers is being conveyed correctly.

= Can I download the collected results? =

of course. It is registered in the WordPress database and can be freely downloaded.
It is saved along with the page and date and time on which the survey was conducted, and can be exported in csv format.

== Screenshots ==

1. Screenshot description for screenshot-1.(png|jpg|jpeg|gif)
2. The second screenshot description

== Upgrade Notice ==

= 0.1.0 =
Initial release.

== Changelog ==

= 0.1.7 =
* Tested with the WordPress 7.2 release candidate.

= 0.1.6 =
* Harden feedback validation, rate limiting, nonce handling, and CSV export escaping.
* Fix feedback metadata formatting and improve form submission error handling.
* Improve caching and CSV export performance, refactor internal services, and update dependencies.

For the full changelog, see the
[GitHub Releases page](https://github.com/ytsuyuzaki/beastfeedbacks/releases).
