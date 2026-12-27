<?php

namespace BirchSeek\Kirby\Article;

/**
 * Turns the Markdown of an article into the text of a textarea field.
 */
final class TextareaBody
{
	/**
	 * @param callable(string, string): ?string $copyImage Gives the file name for a URL and an alt text, or null to keep the URL
	 */
	public static function convert(string $markdown, callable $copyImage): string
	{
		return (string)preg_replace_callback(
			'~!\[((?:\\\\.|[^\]\\\\])*)\]\((https://[^\s)]+)(?:\s+"[^"]*")?\)~',
			static function (array $match) use ($copyImage): string {
				$name = $copyImage($match[2], stripslashes($match[1]));

				// The tag takes the alt text from the file. An alt text with a bracket would end the tag.
				return $name ? "(image: $name)" : $match[0];
			},
			$markdown
		);
	}
}
