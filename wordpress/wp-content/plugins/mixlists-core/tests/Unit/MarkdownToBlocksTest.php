<?php
/**
 * Tests for the write-up converter.
 *
 * @package Mixlists
 */

namespace Mixlists\Tests\Unit;

use Mixlists\Support\MarkdownToBlocks;
use PHPUnit\Framework\TestCase;

final class MarkdownToBlocksTest extends TestCase {

	public function test_first_line_is_the_heading_with_or_without_hashes(): void {
		$this->assertSame( '01 - Minor Mix 1 [28.02.2018]', MarkdownToBlocks::convert( "## 01 - Minor Mix 1 [28.02.2018]\n\nBody." )['heading'] );
		$this->assertSame( '07 - head hands [22.05.2018]', MarkdownToBlocks::convert( "07 - head hands [22.05.2018]\n\nBody." )['heading'] );
	}

	public function test_paragraphs_become_paragraph_blocks_and_soft_breaks_join(): void {
		$blocks = MarkdownToBlocks::convert( "# T\n\nOne\nstill one.\n\nTwo." )['blocks'];

		$this->assertSame(
			"<!-- wp:paragraph -->\n<p>One still one.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:paragraph -->\n<p>Two.</p>\n<!-- /wp:paragraph -->",
			$blocks
		);
	}

	public function test_subheadings_become_heading_blocks_with_level(): void {
		$blocks = MarkdownToBlocks::convert( "# T\n\n### Technical Aside" )['blocks'];

		$this->assertStringContainsString( '<!-- wp:heading {"level":3} -->', $blocks );
		$this->assertStringContainsString( '<h3 class="wp-block-heading">Technical Aside</h3>', $blocks );
	}

	public function test_inline_formatting(): void {
		$blocks = MarkdownToBlocks::convert( "# T\n\nNot `cringe`, **bold**, *soft*, [link](https://example.com)." )['blocks'];

		$this->assertStringContainsString( '<code>cringe</code>', $blocks );
		$this->assertStringContainsString( '<strong>bold</strong>', $blocks );
		$this->assertStringContainsString( '<em>soft</em>', $blocks );
		$this->assertStringContainsString( '<a href="https://example.com">link</a>', $blocks );
	}

	public function test_html_is_escaped_but_quotes_are_left_for_wptexturize(): void {
		$blocks = MarkdownToBlocks::convert( "# T\n\nso began <spotify> & \"it's\"" )['blocks'];

		$this->assertStringContainsString( 'so began &lt;spotify&gt; &amp; "it\'s"', $blocks );
	}

	public function test_javascript_links_are_not_linkified(): void {
		$blocks = MarkdownToBlocks::convert( "# T\n\n[x](javascript:alert(1))" )['blocks'];

		$this->assertStringNotContainsString( '<a ', $blocks );
	}

	public function test_quotes_in_link_urls_cannot_break_out_of_the_attribute(): void {
		$html = MarkdownToBlocks::convert( "# T\n\n[x](https://a.test/\"onmouseover=\"alert(1))" )['blocks'];
		$this->assertStringContainsString( 'href="https://a.test/&quot;onmouseover=&quot;alert(1"', $html );
		$this->assertStringNotContainsString( '" onmouseover', $html );
	}

	public function test_code_spans_are_not_formatted(): void {
		$html = MarkdownToBlocks::convert( "# T\n\nUse `a**b**c` and **bold**." )['blocks'];
		$this->assertStringContainsString( '<code>a**b**c</code>', $html );
		$this->assertStringContainsString( '<strong>bold</strong>', $html );
	}
}
