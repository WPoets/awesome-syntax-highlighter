# Awesome Syntax Highlighter
Server-side syntax highlighting plugin for WordPress with first-class Awesome Enterprise (AWX) shortcode support. A drop-in replacement for Crayon

# v1.0.0

First release. Server-side syntax highlighting for WordPress, built for Awesome Enterprise (AWX) documentation and able to take over from the abandoned Crayon Syntax Highlighter.

## Highlights
- **AWX support:** tags, attributes, type casts, `{paths}` and comments, plus the SQL, CSS, JSON, HTML and JS inside them.
- **Reads Crayon markup as it is:** `<pre class="lang:...">`, `[crayon]` and inline code. Your posts are never rewritten.
- **Language detection:** works out the language when the label is missing or is a vague one such as `xhtml` or `default`.
- **Samples stay samples:** code can't run as a shortcode, in WordPress or in the Awesome parser.
- **Code block panel:** set the language, title, highlighted lines and line numbers in the block editor.
- **Light on the front end:** highlighting is done on the server and cached. The only JavaScript is the copy button.
- **Themes:** choose a theme, plus an optional second one for dark mode.
- **WP-CLI:** `wp awx-highlight scan` lists the code samples in classic content without changing anything.

## Requirements
- WordPress 6.4+
- PHP 8.2+ (tested on 8.2, 8.3, 8.4 and 8.5)
- mbregex, usually included with mbstring. Without it, code shows without colours.

## Switching from Crayon
1. Install and activate this plugin.
2. Deactivate Crayon.
3. Clear your page cache.

## Known limitation
Classic posts printed through Awesome's `m.the_content` skip WordPress's `the_content` filter. Call `awx_highlight_content( $html )` in those templates.

## Credits
Built on [Phiki](https://github.com/phikiphp/phiki) 2.2.1 by Ryan Chandler (MIT).
