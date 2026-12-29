=== Te Reo Tags ===
Contributors: karaitianataiuru
Tags: te reo maori, accessibility, screen reader, language, maori
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Marks te reo Māori words and phrases as Māori, so screen readers pronounce them properly and search engines recognise them.

== Description ==

Screen readers read every word on a page in the page's language. On an English page, te reo Māori is read with English pronunciation, often badly. Te Reo Tags fixes this by marking te reo Māori words and phrases as Māori (`lang="mi"`). Screen readers that support Māori can then pronounce them in Māori, and search engines and translation tools know which parts of the page are te reo.

It is also what the Web Content Accessibility Guidelines ask for: the language of each passage should be marked in the page code (WCAG 3.1.2, Language of Parts).

= How it works =

When a post or page is shown, Te Reo Tags finds te reo Māori words and phrases and marks them. Phrases are kept together, so "Te Tiriti o Waitangi", "tino rangatiratanga" and "kei te pai" are each marked as one phrase.

* **Your content is never changed.** Tagging happens as the page is shown, so you can turn the plugin off at any time and your posts are exactly as you wrote them.
* **Works with any editor**: the block editor, the Classic editor and page builders that use the normal post content.
* **Recognises more than 58,000 te reo Māori words** from Te Ngutu Kura, plus any word written with macrons.
* **Careful with words that are also English.** Words such as "he", "to", "me" and "mate" are only marked inside a te reo phrase, never on their own in an English sentence.
* **Careful with names.** A capitalised word that could be someone's English name (Tina, Rita, Karen) is not marked on its own. Known Māori names, iwi and places are.
* **Leaves alone** links and other HTML attributes, code, acronyms such as AI, and anything already marked with a language.

= Per-post settings =

Each post and page has a **Te reo tags** box in the editor sidebar:

* **Tag te reo words and phrases** (the default).
* **The whole post is in te reo Māori**: the whole post is marked as Māori.
* **Don't tag this post.**

= Settings =

**Settings → Te Reo Tags** lets you:

* **Try it**: paste some text and see exactly what would be tagged.
* Choose which content types are tagged.
* Add words to **Always tag** (for example a marae, hapū or person's name) or **Never tag**.
* Underline tagged words on your site for logged-in editors, to check what is being tagged. Visitors never see this.

= For theme developers =

Use `te_reo_tags( $html )` to tag te reo in any other HTML your theme outputs.

== Installation ==

1. In WordPress, go to **Plugins → Add New**, search for "Te Reo Tags" and click **Install Now**, then **Activate**. Or upload the plugin zip under **Plugins → Add New → Upload Plugin**.
2. That's it: te reo in your posts and pages is tagged straight away.
3. To check what is tagged, use **Settings → Te Reo Tags → Try it**, or turn on the underline for logged-in editors.

== Frequently Asked Questions ==

= Will visitors see any difference? =

No. The tags are in the page code only. Screen reader users will hear te reo pronounced better, if their screen reader has a Māori voice or supports Māori pronunciation.

= Does it change my posts? =

No. Nothing is saved to your posts. Turn the plugin off and the tags are gone.

= A te reo word isn't tagged. What do I do? =

Add it to **Always tag** under Settings → Te Reo Tags. Writing te reo with macrons also helps: any word with macrons is recognised.

= An English word or name is tagged by mistake. What do I do? =

Add it to **Never tag**. For a single post, choose **Don't tag this post** in the editor sidebar.

= Are post titles tagged? =

Not automatically, because titles are also used inside page code where tags can't go. Theme developers can tag titles where they are displayed with `te_reo_tags()`.

= Does it slow my site down? =

Tagging a typical post takes a few milliseconds.

== Screenshots ==

1. Settings → Te Reo Tags, with "Try it" highlighting the te reo that would be tagged.
2. The Te reo tags box in the editor sidebar.

== Changelog ==

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.0 =
First release.

== Credits and licences ==

* Te reo Māori word list: Te Ngutu Kura, © 2002–2016 Karaitiana N Taiuru, http://www.taiuru.maori.nz. This copy is released by the author under the GNU General Public License v2 or later.
* Te Reo Tags: Karaitiana Taiuru.
