<?php
/**
 * Integration tests. Usage: php tests/run.php /path/to/wordpress [/path/to/aw2_library.php]
 */
error_reporting( E_ALL );
$_SERVER['HTTP_HOST'] = 'localhost:8099';
$problems = array();
set_error_handler( function ( $no, $msg, $file, $line ) use ( &$problems ) {
	if ( ( error_reporting() & $no ) && str_contains( $file, 'awx-syntax-highlighter' ) ) {
		$problems[] = "$msg in " . basename( $file ) . ":$line";
	}
	return true;
} );
require rtrim( $argv[1], '/' ) . '/wp-load.php';
$GLOBALS['wpdb']->query( "DELETE FROM {$GLOBALS['wpdb']->options} WHERE option_name LIKE '%awxh%'" );

$pass = 0; $fail = 0;
function ok( $name, $cond, $detail = '' ) {
	global $pass, $fail;
	$cond ? $pass++ : $fail++;
	if ( ! $cond ) { echo "FAIL $name\n     " . substr( (string) $detail, 0, 700 ) . "\n"; }
}
/** What a visitor would see and copy: text of each <pre><code>. */
function samples( $html ) {
	preg_match_all( '#<pre class="[^"]*awxh[^>]*><code[^>]*>(.*?)</code></pre>#s', $html, $m );
	return array_map( fn( $c ) => html_entity_decode( strip_tags( $c ), ENT_QUOTES | ENT_HTML5 ), $m[1] );
}
function lang( $html ) { return preg_match( '/data-language="([^"]+)"/', $html, $m ) ? $m[1] : null; }
$content = fn( $s ) => apply_filters( 'the_content', $s );

$GLOBALS['ran'] = 0;
foreach ( array( 'template.get', 'env.get', 'boom' ) as $tag ) {
	add_shortcode( $tag, function () { $GLOBALS['ran']++; return 'EXECUTED'; } );
}

// 1. Fidelity: the sample survives the whole filter chain byte for byte.
$awx = <<<'A'
//* a comment
   over two lines *//
[mysqli.multi.fetch.rows o.set="template.posts"]
  SELECT ID FROM [esc.table template.t /] WHERE a = 'x' AND b LIKE '%[esc.like r.q /]%';
[/mysqli.multi.fetch.rows]

[loop.@i template.posts]
	<a href="[template.get url /]?a=1&amp;b=2" class='c'>"[boom]" -- it's & 5 < 6 ... :)</a>
[/loop.@i]
https://example.com/video
[env.get x /]
A;
$pre = '<p>Hi</p><pre class="lang:xhtml decode:true " title="demo &amp; [boom]">' . htmlspecialchars( $awx, ENT_NOQUOTES ) . '</pre><p>Bye [boom]</p>';
$out = $content( $pre );
ok( 'crayon fidelity', samples( $out )[0] === $awx, var_export( samples( $out ), true ) );
ok( 'xhtml label becomes awx', 'awx' === lang( $out ), lang( $out ) );
ok( 'only the real shortcode ran', 1 === $GLOBALS['ran'], $GLOBALS['ran'] );
ok( 'title kept', str_contains( $out, 'data-title="demo &amp; &#x5B;boom&#x5D;"' ), $out );
ok( 'no paragraph or br damage', ! preg_match( '#<pre.*?(<p>|<br).*?</pre>#s', $out ), $out );
ok( 'colours present', substr_count( $out, 'style="color:#' ) > 10, $out );
ok( 'highlighting twice changes nothing', awx_highlight_content( $out ) === $out );

// 2. Crayon settings.
$out = $content( '<pre class="lang:php decode:true mark:2,4-5 start-line:10 nums:false">$a = 1;' . "\n\$b = 2;\n\$c = 3;\n\$d = 4;\n\$e = 5;</pre>" );
ok( 'marks', 3 === substr_count( $out, 'awxh-mark' ), $out );
ok( 'nums:false', ! str_contains( $out, 'awxh-numbers' ), $out );
ok( 'php', 'php' === lang( $out ) );
$out = $content( '<pre class="lang:js start-line:10">let a = 1;</pre>' );
ok( 'start line', str_contains( $out, '--awxh-start:9' ) && 'javascript' === lang( $out ), $out );
$out = $content( '[crayon lang="mysql" title="q"]SELECT 1 &lt; 2;[/crayon]' );
ok( 'crayon shortcode', array( 'SELECT 1 < 2;' ) === samples( $out ) && 'sql' === lang( $out ), $out );
$out = $content( 'See <span class="lang:default decode:true crayon-inline">[template.get x /]</span> and <code>[env.get y /]</code>.' );
ok( 'inline code is inert', ! str_contains( $out, 'EXECUTED' ) && 2 === substr_count( $out, '<code>' ), $out );

// 3. Decoding.
$out = $content( '<pre class="lang:html decode:false">&amp;nbsp; stays</pre>' );
ok( 'decode:false keeps entities', array( '&amp;nbsp; stays' ) === samples( $out ), $out );
$out = $content( '<pre class="lang:xhtml"><div title="a">&nbsp;x</div></pre>' );
ok( 'raw html kept', array( '<div title="a">&nbsp;x</div>' ) === samples( $out ), $out );
$out = $content( "<pre>a<br />b&lt;c</pre>" );
ok( 'br becomes newline', array( "a\nb<c" ) === samples( $out ), $out );
$out = $content( '<pre class="lang:php decode:true">$a =&nbsp;1;</pre>' );
ok( 'nbsp becomes space', array( '$a = 1;' ) === samples( $out ), $out );

// 4. Detection.
$cases = array(
	array( 'xhtml', '$temp[\'action\'] = \'x\';' . "\n" . 'echo \aw2\service\run([\'service\'=>\'core\'],null,$temp);', 'php' ),
	array( 'xhtml', '$handlers = &aw2_library::get_array_ref(\'handlers\');', 'php' ),
	array( 'xhtml', '<div class="a">x</div>', 'html' ),
	array( 'default', 'git commit -m "x"', 'text' ),
	array( '', '[template.set a=1 /]', 'awx' ),
	array( 'js', '<script type="spa/axn" axn="core.run_script">a();</script>', 'awx' ),
	array( 'js', '$(".a").click();', 'javascript' ),
	array( 'sh', 'ls -la', 'shellscript' ),
	array( 'brainfudge', '+++', 'text' ),
	array( 'objc', 'int a;', 'objective-c' ),
);
foreach ( $cases as [ $label, $code, $want ] ) {
	ok( "detect $label -> $want", $want === AwxHighlighter\Language::resolve( $label, $code ), AwxHighlighter\Language::resolve( $label, $code ) );
}

// 5. Blocks.
$GLOBALS['ran'] = 0;
$block = "<!-- wp:code {\"awxhLanguage\":\"awx\",\"awxhTitle\":\"a.awx\",\"awxhMark\":\"1\",\"awxhNumbers\":\"off\"} -->\n<pre id=\"x1\" class=\"wp-block-code alignwide\"><code>&#91;template.get a /]\n&lt;b&gt;<strong>hi</strong>&lt;/b&gt;</code></pre>\n<!-- /wp:code -->";
$out = $content( $block );
ok( 'block', array( "[template.get a /]\n<b>hi</b>" ) === samples( $out ), $out );
ok( 'block options', str_contains( $out, 'alignwide' ) && str_contains( $out, 'id="x1"' ) && str_contains( $out, 'data-title="a.awx"' ) && str_contains( $out, 'awxh-mark' ) && ! str_contains( $out, 'awxh-numbers' ), $out );
ok( 'block inert', 0 === $GLOBALS['ran'] );
$out = $content( "<!-- wp:code -->\n<pre class=\"wp-block-code\"><code class=\"language-css\">a{}</code></pre>\n<!-- /wp:code -->" );
ok( 'block class language', 'css' === lang( $out ), $out );
$verse = "<!-- wp:preformatted -->\n<pre class=\"wp-block-preformatted\">plain [boom]</pre>\n<!-- /wp:preformatted -->";
ok( 'preformatted untouched', ! str_contains( $content( $verse ), 'awxh' ), $content( $verse ) );

// 6. Every bundled language runs, and gives the source back.
$sample = "<a href='x'>é</a> /* c */ \"s\" {k: [1, 2]} # x\n\n\$v = function() { return 'ü'; }\n\t日本 end";
foreach ( AwxHighlighter\Language::all() as $id ) {
	$html = awx_highlight_code( $sample, $id );
	ok( "round trip $id", array( $sample ) === samples( $html ), $html );
}
// Markdown and friends embed languages that are not bundled.
ok( 'missing embedded grammar', array( "```haskell\nx = 1\n```" ) === samples( awx_highlight_code( "```haskell\nx = 1\n```", 'markdown' ) ) );
ok( 'invalid utf-8 is safe', str_contains( awx_highlight_code( "a \xB1 [b.c /]", 'php' ), '<pre' ) );
ok( 'escapes html', ! str_contains( awx_highlight_code( '<script>alert(1)</script>', 'html', array( 'title' => '"><script>' ) ), '<script' ) );
$big = str_repeat( "[env.get a /] text\n", 8000 );
$t = microtime( true );
ok( 'huge sample is protected', ! str_contains( $content( '<pre>' . $big . '</pre>' ), 'EXECUTED' ) && microtime( true ) - $t < 5 );

// 7. Dark theme.
update_option( 'awxh_settings', array( 'theme' => 'github-light-default', 'dark_theme' => 'monokai', 'numbers' => true, 'copy' => true, 'plain_pre' => false ) );
$out = $content( $pre );
ok( 'dual themes', str_contains( $out, 'awxh-dual' ) && substr_count( $out, '--awxh-c:' ) > 10, $out );
ok( 'plain pre off', ! str_contains( $content( '<pre>x</pre>' ), 'awxh' ) );
foreach ( array_map( fn( $f ) => basename( $f, '.json' ), glob( AWXH_DIR . 'lib/phiki/resources/themes/*.json' ) ) as $theme ) {
	update_option( 'awxh_settings', array( 'theme' => $theme ) );
	$html = awx_highlight_code( '[env.get x /]', 'awx' );
	ok( "theme $theme", (bool) preg_match( '/style="color:#[0-9a-f]{3,8};background-color:#[0-9a-f]{3,8}/i', $html ), $html );
}
delete_option( 'awxh_settings' );

// 8. Speed.
$t = microtime( true ); awx_highlight_code( $awx . "\n//* cold *//", 'awx' ); $cold = ( microtime( true ) - $t ) * 1000;
$t = microtime( true ); awx_highlight_code( $awx . "\n//* cold *//", 'awx' ); $warm = ( microtime( true ) - $t ) * 1000;

// 9. The real Awesome parser, run twice over the output.
if ( ! empty( $argv[2] ) ) {
	defined( 'IS_WP' ) || define( 'IS_WP', true );
	foreach ( array( 'HANDLERS_PATH' => '/tmp' ) as $k => $v ) { defined( $k ) || define( $k, $v ); }
	require $argv[2];
	$html  = $content( $pre );
	$twice = aw2_library::parse_shortcode( aw2_library::parse_shortcode( $html ) );
	ok( 'survives the Awesome parser twice', samples( $twice )[0] === $awx, print_r( samples( $twice ), true ) );
	$weak = str_replace( array( '&#x5B;', '&#x5D;', '&#x2A;' ), array( '&#91;', '&#93;', '*' ), $html );
	$weak = aw2_library::parse_shortcode( aw2_library::parse_shortcode( $weak ) );
	echo '     (control: with &#91; the sample ', ( samples( $weak )[0] ?? '' ) === $awx ? 'also survives' : 'is damaged', ")\n";
}

ok( 'no PHP notices or deprecations', ! $problems, implode( "\n     ", array_slice( array_unique( $problems ), 0, 8 ) ) );
printf( "PHP %s, WP %s: %d passed, %d failed. First render %.0f ms, cached %.2f ms, peak %.0f MB\n", PHP_VERSION, get_bloginfo( 'version' ), $pass, $fail, $cold, $warm, memory_get_peak_usage() / 1048576 );
exit( $fail ? 1 : 0 );
