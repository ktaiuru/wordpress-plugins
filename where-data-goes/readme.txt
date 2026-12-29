=== Where Data Goes ===
Contributors: karaitianataiuru
Tags: privacy, data sovereignty, gdpr, third party, audit
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Finds outside services your site sends data to and shows the country each company is based in. For data sovereignty, privacy policies and audits.

== Description ==

Most websites quietly send data to dozens of other companies: fonts, analytics, embedded videos, spam protection, newsletter forms, plugin update checks, email services and AI tools. Each one learns something about your visitors or your organisation, and each is subject to the laws of the country it is based in.

Where Data Goes lists the services it finds in one report, so you can see where your site's data goes and decide whether that fits your obligations. It was built for Māori organisations, iwi and hapū thinking about Māori data sovereignty, and it is just as useful for any organisation writing a privacy policy or checking data residency.

= What it checks =

**1. What visitors' browsers load.** Click **Check pages now** and the plugin loads your home page and up to 25 recent posts and pages, in two ways:

* as a logged-out visitor sees them, reading the page's code for things loaded from other sites: scripts, stylesheets, fonts, images, embedded videos and maps, and forms that send entries to another service;
* in your browser, using the browser's own record of what the page loaded, so it also catches many services that scripts load later, such as analytics and advertising tags.

**2. What your server contacts.** From the moment it is activated, the plugin records the outside services your server contacts through WordPress's own request functions, and which plugin or theme made the request: updates, licence checks, backups, spam filters, AI services and so on.

**3. Where your email goes.** It records the mail server your site sends email through, such as Microsoft 365, Gmail or SendGrid.

= The report =

**Tools → Where data goes** shows one row per outside service:

* the service and its address
* the company behind it, and **the country the company is based in**
* what it is used for (fonts, analytics, video, email…)
* whether visitors' browsers, your server or your email sends data to it
* which plugin or theme made the request, or how your pages load the service (script, image, embedded frame…)

A summary counts services by country, with New Zealand services listed first. Download the whole report as a spreadsheet for a privacy review or a board paper.

More than 100 addresses of common services are recognised. Anything else is listed as "Not identified" with its address.

No automatic check can find everything. See "Why might some services be missing?" in the FAQ for what the plugin can miss.

= Show visitors where their data goes =

Add the shortcode `[where_data_goes]` to any page, such as your Privacy Policy, and visitors see a plain-language list:

* **When you visit this website, your browser connects to these services**: for example "Google Fonts, for fonts. Google LLC, based in the United States."
* **Our website's server sends information to these services**
* **Emails from this website are sent through**

It starts with a summary of the countries the companies are based in, ends with the date the list was last checked, and updates whenever you check your pages again. In the block editor, use a Shortcode block.

The public list never shows plugin or theme names or page addresses, because a published list of a site's plugins helps attackers. You choose whether to include server and email services, whether unidentified services are named or just counted, and any addresses to leave out. A suggested section is also added to WordPress's privacy policy guide (Settings → Privacy → Policy guide).

= Why "based in" matters =

Where a company is based decides whose laws can require it to hand over data, wherever its servers are. That is the difference between data residency (where data is stored) and data sovereignty (who has authority over it). The report shows the company's home country; check the company's privacy policy for where your data is actually stored.

= Privacy =

* The plugin records only the address of each service, never the data sent.
* Results are stored in your own WordPress database and never sent anywhere.
* The plugin itself contacts no outside service.
* Uninstalling the plugin deletes its records.

== Installation ==

1. In WordPress, go to **Plugins → Add New**, search for "Where Data Goes" and click **Install Now**, then **Activate**. Or upload the plugin zip under **Plugins → Add New → Upload Plugin**.
2. Go to **Tools → Where data goes** and click **Check pages now**.
3. Leave the plugin running for a week or two, then check the report again. Some server requests, such as updates and backups, only happen now and then.

== Frequently Asked Questions ==

= Why might some services be missing? =

* **On your pages:** some services only load after a visitor accepts cookies, clicks a button, or opens a particular page. The page check covers your home page and up to 25 recent posts and pages. Use your browser's developer tools to check others.
* **On your server:** the plugin sees requests made through WordPress's own request functions, which most plugins use. It cannot see a plugin that connects another way, or anything your web host runs outside WordPress.
* **Over time:** server requests and email are only recorded while the plugin is active, so a service used once a month may take a month to appear. The record holds up to 300 services.

= Why does a service show "Not identified"? =

The plugin recognises more than 100 addresses used by common services. For others, search the address shown to find the company. Many smaller services are run on Google, Amazon, Microsoft or Cloudflare infrastructure.

= Is "based in" where my data is stored? =

Not necessarily. It is the company's home country, which decides whose laws apply to it. Many companies store data in several countries. Check each company's privacy policy or data processing terms for storage locations.

= Does it slow my site down? =

No. Recording server requests adds a tiny amount of work only when your site contacts another service, and the results are saved once at the end of the page load. Visitors' pages are not affected.

= Can visitors see the report? =

Only if you add the `[where_data_goes]` shortcode to a page. The full report under Tools is for administrators only. The public version leaves out plugin and theme names and page addresses.

= How do I start again? =

Click **Clear results and start again** at the bottom of the report.

== Screenshots ==

1. The report, with services grouped by the country each company is based in.
2. The public list on a Privacy Policy page.

== Changelog ==

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.0 =
First release.

== Credits ==

Plugin: Karaitiana Taiuru. Company and country details are as at December 2026.
