<?php
/**
 * Converts the small Markdown subset used by the mixlist write-ups into
 * block editor markup.
 *
 * @package Mixlists
 */

namespace Mixlists\Support;

/**
 * Supports headings, paragraphs, `code`, **bold**, *italic* and [links](url).
 * The output is serialized blocks, so each paragraph is its own editable
 * block in Gutenberg instead of one "Classic" blob. Pure PHP (no WordPress
 * calls) so it is unit-testable in isolation.
 */
final class MarkdownToBlocks {

	/**
	 * Splits a write-up into its title line and block markup.
	 *
	 * @param string $markdown Raw file contents.
	 * @return array{heading:string,blocks:string}
	 */
	public static function convert( string $markdown ): array {
		$markdown = str_replace( array( "\r\n", "\r" ), "\n", $markdown );
		$chunks   = preg_split( '/\n\s*\n/', trim( $markdown ) );
		$heading  = trim( (string) array_shift( $chunks ), "# \t" );

		$blocks = array();
		foreach ( $chunks as $chunk ) {
			$chunk = trim( $chunk );
			if ( '' === $chunk ) {
				continue;
			}
			if ( preg_match( '/^(#{2,6})\s+(.+)$/', $chunk, $match ) ) {
				$level    = strlen( $match[1] );
				$blocks[] = sprintf(
					"<!-- wp:heading {\"level\":%d} -->\n<h%d class=\"wp-block-heading\">%s</h%d>\n<!-- /wp:heading -->",
					$level,
					$level,
					self::inline( $match[2] ),
					$level
				);
				continue;
			}
			$text     = preg_replace( '/\s*\n\s*/', ' ', $chunk );
			$blocks[] = "<!-- wp:paragraph -->\n<p>" . self::inline( $text ) . "</p>\n<!-- /wp:paragraph -->";
		}

		return array(
			'heading' => $heading,
			'blocks'  => implode( "\n\n", $blocks ),
		);
	}

	/**
	 * Escapes text, then applies inline formatting.
	 *
	 * @param string $text Plain Markdown text.
	 */
	private static function inline( string $text ): string {
		// Quotes stay literal (safe in text nodes) so wptexturize can curl them on output.
		$html = htmlspecialchars( $text, ENT_NOQUOTES | ENT_HTML5, 'UTF-8' );

		// Code spans are literal: set them aside so no formatting applies inside them.
		$code = array();
		$html = preg_replace_callback(
			'/`([^`]+)`/',
			static function ( array $m ) use ( &$code ): string {
				$code[] = '<code>' . $m[1] . '</code>';
				return "\u{E000}" . ( count( $code ) - 1 ) . "\u{E001}";
			},
			$html
		);

		$html = preg_replace( '/\*\*(.+?)\*\*/', '<strong>$1</strong>', $html );
		$html = preg_replace( '/(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?![\w*])/', '<em>$1</em>', $html );
		$html = preg_replace_callback(
			'/\[([^\]]+)\]\((https?:\/\/[^)\s]+)\)/',
			// The URL goes into an attribute, so its quotes must be escaped too
			// (the text was escaped with ENT_NOQUOTES, which leaves " as is).
			static fn( array $m ): string => '<a href="' . str_replace( array( '"', "'" ), array( '&quot;', '&#039;' ), $m[2] ) . '">' . $m[1] . '</a>',
			$html
		);

		return preg_replace_callback(
			"/\u{E000}(\d+)\u{E001}/",
			static fn( array $m ): string => $code[ (int) $m[1] ],
			$html
		);
	}
}
