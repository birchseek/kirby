<?php

namespace BirchSeek\Kirby\Page;

/**
 * The tags of an article for the head of its page.
 */
final readonly class PageTags
{
	/**
	 * @param array<string, string> $meta The content by name. A name with "og:" is an Open Graph property. With no meta
	 *                                    tags, there is no canonical link
	 */
	public function __construct(private string $url, private array $meta, private string $jsonLd) {}

	/**
	 * Adds the structured data, and the meta tags that the page does not have.
	 */
	public function addTo(string $html): string
	{
		$end = stripos($html, '</head>');
		if ($end === false) {
			return $html;
		}
		$head = substr($html, 0, $end);
		$tags = [];

		if ($this->meta && !preg_match('~<link[^>]+rel=["\']?canonical\b~i', $head)) {
			$tags[] = '<link rel="canonical" href="' . htmlspecialchars($this->url) . '">';
		}

		foreach (array_filter($this->meta) as $name => $content) {
			$attribute = str_starts_with($name, 'og:') ? 'property' : 'name';
			if (!preg_match('~<meta[^>]+' . $attribute . '=["\']?' . $name . '["\'\s>]~i', $head)) {
				$tags[] = '<meta ' . $attribute . '="' . $name . '" content="' . htmlspecialchars($content) . '">';
			}
		}
		if ($this->jsonLd !== '') {
			$tags[] = '<script type="application/ld+json">' . str_replace('<', '\u003c', $this->jsonLd) . '</script>';
		}

		return $tags ? substr_replace($html, implode("\n", $tags) . "\n", $end, 0) : $html;
	}
}
