<?php

namespace BirchSeek\Kirby\Tests;

use BirchSeek\Kirby\Article\BlocksBody;
use BirchSeek\Kirby\Article\TextareaBody;
use PHPUnit\Framework\TestCase;

final class BodyTest extends TestCase
{
	public function testTextareaUsesTheCopiedImages(): void
	{
		$seen = [];
		$text = TextareaBody::convert(
			"One ![A \\[b\\] (c)](https://api.birchseek.com/m/a.webp) ![x](https://example.com/b.png) [link](https://example.com/)",
			static function (string $url, string $alt) use (&$seen): ?string {
				$seen[] = [$url, $alt];

				return str_contains($url, 'birchseek') ? 'a.webp' : null;
			}
		);

		self::assertSame('One (image: a.webp) ![x](https://example.com/b.png) [link](https://example.com/)', $text);
		self::assertSame(['https://api.birchseek.com/m/a.webp', 'A [b] (c)'], $seen[0]);
	}

	public function testBlocks(): void
	{
		$blocks = json_decode(BlocksBody::convert(
			'<h2>Title</h2><p>Text <a href="https://example.com/">link</a></p>'
			. '<p><img src="https://api.birchseek.com/m/a.webp" alt="A"></p><p><img src="https://example.com/b.png" alt="B"></p>'
			. '<iframe src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ" title="V"></iframe>'
			. '<table><tr><td onclick="x()">Cell</td></tr></table>',
			static fn (string $url, string $alt): ?string => $alt === 'A' ? 'file://a' : null
		), true);

		self::assertSame(['heading', 'text', 'image', 'image', 'video', 'markdown'], array_column($blocks, 'type'));
		self::assertSame(['file://a'], $blocks[2]['content']['image']);
		self::assertSame('A', $blocks[2]['content']['alt']);
		self::assertSame('https://example.com/b.png', $blocks[3]['content']['src']);
		self::assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', $blocks[4]['content']['url']);
		self::assertStringNotContainsString('onclick', $blocks[5]['content']['text']);
	}
}
