=== NZ Place Names Check ===
Contributors: karaitianataiuru
Tags: place names, new zealand, te reo maori, macrons, gazetteer
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Flags out-of-date and anglicised New Zealand place names, such as Wanganui → Whanganui and Taupo → Taupō, using the official NZ Gazetteer.

== Description ==

Many New Zealand place names have been officially corrected or restored: Whanganui, Taupō, Kaikōura, Whangārei, Paekākāriki, Remutaka, Taranaki Maunga, and thousands more. NZ Place Names Check finds the old forms in your writing and offers the official name, using data from the New Zealand Gazetteer kept by the New Zealand Geographic Board Ngā Pou Taunaha o Aotearoa.

= In the editor =

A **Place names** box sits in the sidebar of every post and page, in both the block editor and the Classic editor. Click **Check place names** and it lists:

* **Out-of-date place names**: names the Gazetteer records as replaced (Wanganui → Whanganui, Rimutaka → Remutaka), and names whose official form has macrons (Taupo → Taupō, Waitemata Harbour → Waitematā Harbour). Fix them one at a time, or all at once with **Fix all**.
* **Check these place names**: renamed places (Mount Egmont → Taranaki Maunga) and official dual names (Hauraki Gulf → Hauraki Gulf / Tīkapa Moana). The old name can be right, for example when writing about history, so these are never changed automatically.

For each name you can **Fix** it, **Show** where it is, **Ignore** it in this post, or **Always ignore** it on your site.

= Across the whole site =

**Tools → Check place names** checks every published post and page and lists each out-of-date name with the pages it appears on. Nothing is changed. It is available to Administrators and Editors.

= Careful by design =

* Names are only matched with their capital letters, as place names are written.
* A name is only flagged if no current place uses it. For example, "Mount Cook" is not flagged, because it is also the name of a Wellington suburb.
* Renamed places are not flagged when they are part of a longer name, such as "National Park" in "Tongariro National Park".
* Quotations are left alone by default, so a historical quote keeps its original spelling.
* Web addresses, code and shortcodes are never checked or changed.

= Privacy =

Everything runs in your browser and on your own site. No text is sent to any outside service.

== Installation ==

1. In WordPress, go to **Plugins → Add New**, search for "NZ Place Names Check" and click **Install Now**, then **Activate**. Or upload the plugin zip under **Plugins → Add New → Upload Plugin**.
2. Open any post or page. The **Place names** box is in the sidebar.
3. To check the whole site, go to **Tools → Check place names**.

== Frequently Asked Questions ==

= Where does the data come from? =

From NZ Place Names (NZGB), published by Toitū Te Whenua Land Information New Zealand under the Creative Commons Attribution 4.0 International licence. The plugin uses names the Gazetteer records as replaced, and official names that have macrons. This version uses Gazetteer data from November 2026.

= Why isn't a place name flagged? =

Some names are still in current use somewhere, so they can't be flagged safely. Some places have not yet been reviewed by the Geographic Board, so the Gazetteer still records them without macrons.

= Does it work with the spell checker Te Ngutu Kura? =

Yes. They are separate plugins and can be used together. Te Ngutu Kura checks spelling and te reo Māori words; NZ Place Names Check checks place names.

= Can I stop a name being flagged? =

Click **Always ignore** next to it in the editor, or add it under **Settings → NZ Place Names**.

== Screenshots ==

1. The Place names box in the editor sidebar.
2. Tools → Check place names, listing out-of-date names across the site.

== Changelog ==

= 1.0.0 =
* First release, with NZ Gazetteer data from November 2026.

== Upgrade Notice ==

= 1.0.0 =
First release.

== Credits and licences ==

* Place name data: NZ Place Names (NZGB), Toitū Te Whenua Land Information New Zealand, https://data.linz.govt.nz/layer/51681-nz-place-names-nzgb/, licensed under Creative Commons Attribution 4.0 International. The plugin uses a selection of the names, matched as described above.
* Plugin: Karaitiana Taiuru.

== Source code ==

`assets/nzpn.js` is built from the readable source in `src/`, which includes the place name data (`src/places.json`):

`npx esbuild src/main.js --bundle --minify --format=iife --target=es2020 --outfile=assets/nzpn.js`
