<?php

namespace BirchSeek\Kirby\Tests;

use BirchSeek\Kirby\Page\PageTags;
use PHPUnit\Framework\TestCase;

final class PageTagsTest extends TestCase
{
	public function testAddsOnlyTheMissingTags(): void
	{
		$tags = new PageTags('https://example.com/a?b&c', ['og:title' => 'New', 'og:image' => '', 'og:description' => 'A "b" <c>', 'twitter:card' => 'summary'], '');

		self::assertSame(
			'<head><meta property="og:title" content="Old">'
			. '<link rel="canonical" href="https://example.com/a?b&amp;c">' . "\n"
			. '<meta property="og:description" content="A &quot;b&quot; &lt;c&gt;">' . "\n"
			. '<meta name="twitter:card" content="summary">' . "\n" . '</head><body></body>',
			$tags->addTo('<head><meta property="og:title" content="Old"></head><body></body>')
		);
	}

	public function testKeepsTheCanonicalLinkOfThePage(): void
	{
		$html = '<head><link href="/x" rel="canonical"></head>';

		self::assertStringNotContainsString('example.com', (new PageTags('https://example.com/', ['og:title' => 'New'], ''))->addTo($html));
	}

	public function testStructuredDataCannotCloseItsElement(): void
	{
		self::assertSame(
			'<head><script type="application/ld+json">{"name":"\u003c/script>$1"}</script>' . "\n" . '</head>',
			(new PageTags('https://example.com/a?b&c', [], '{"name":"</script>$1"}'))->addTo('<head></head>')
		);
	}

	public function testLeavesAPageWithNoHeadAlone(): void
	{
		self::assertSame('{}', (new PageTags('https://example.com/a?b&c', ['og:title' => 'New'], '{}'))->addTo('{}'));
	}
}
