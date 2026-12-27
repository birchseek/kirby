<?php

namespace BirchSeek\Kirby\Article;

use Kirby\Data\Json;
use Kirby\Parsley\Parsley;
use Kirby\Parsley\Schema\Blocks as BlocksSchema;
use Kirby\Toolkit\Str;

/**
 * Turns the HTML of an article into the value of a blocks field.
 */
final class BlocksBody
{
	private const VIDEO = '~^https://(?:www\.)?youtube\.com/watch\?v=([\w-]+)$~';

	/**
	 * @param callable(string, string): ?string $copyImage Gives the file for a URL and an alt text, or null to keep the URL
	 */
	public static function convert(string $html, callable $copyImage): string
	{
		$blocks = [];

		foreach ((new Parsley($html, new BlocksSchema()))->blocks() as $block) {
			$content = $block['content'] ?? [];

			if ($block['type'] === 'image' && $file = $copyImage($content['src'], (string)$content['alt'])) {
				$content = ['location' => 'kirby', 'image' => [$file], 'src' => ''] + $content;
			}

			// Kirby parses the player into the address of the video, and that one sets cookies.
			if ($block['type'] === 'video') {
				$content['url'] = preg_replace(self::VIDEO, 'https://www.youtube-nocookie.com/embed/$1', $content['url']);
			}

			$blocks[] = ['content' => $content, 'id' => Str::uuid(), 'isHidden' => false, 'type' => $block['type']];
		}

		return Json::encode($blocks);
	}
}
