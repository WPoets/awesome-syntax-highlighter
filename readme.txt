=== AWX Syntax Highlighter ===
Contributors: wpoets
Tags: syntax highlighting, code, shortcode, crayon, awesome enterprise
Requires at least: 6.4
Tested up to: 6.9
Requires PHP: 8.2
Stable tag: 1.0.0
License: GPL-3.0-or-later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Server-side syntax highlighting with support for Awesome Enterprise (AWX) shortcodes. Reads old Crayon markup as it is.

== Description ==

* Colours are added on the server. The only JavaScript is the copy button.
* Highlights AWX tags, attributes, casts, `{paths}` and comments, plus the SQL, CSS, JSON, HTML and JavaScript inside them.
* Reads Crayon's `<pre class="lang:php decode:true mark:2-4">`, `[crayon]` and inline code. Posts are never rewritten.
* Works out the language when the stored label is empty, "default", "xhtml" or "html".
* Code samples cannot run as shortcodes, in WordPress or in the Awesome parser.
* Adds a Syntax highlighting panel to the core Code block.

Requires mbregex (part of mbstring on most hosts). Without it, code shows without colours.

= For developers =

`awx_highlight_content( $html )` highlights the samples in post content. Use it where a template prints content without the `the_content` filter, such as Awesome's `m.the_content` with classic (non-block) posts.
`awx_highlight_code( $code, $language, $options )` highlights raw code. Options: title, mark, start, numbers.
`window.awxhInit( element )` adds copy buttons to content loaded with JavaScript.

Filters: `awxh_settings`, `awxh_language`, `awxh_enqueue`.

WP-CLI: `wp awx-highlight scan [--posts] [--format=csv]` lists the samples in classic content. Read-only.

= Credits =

Bundles Phiki 2.2.1 by Ryan Chandler (MIT, see lib/phiki/LICENSE), renamed to its own namespace, with the grammars and themes it ships.

== Installation ==

1. Upload and activate the plugin.
2. Deactivate Crayon Syntax Highlighter.
3. Clear the page cache.

== Changelog ==

= 1.0.0 =
* First release.
