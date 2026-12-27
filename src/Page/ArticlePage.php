<?php

namespace BirchSeek\Kirby\Page;

use BirchSeek\Kirby\Article\ArticleWriter;
use BirchSeek\Kirby\Settings\Settings;
use Kirby\Cms\Page;
use Kirby\Data\Json;

/**
 * Adds the structured data and the missing meta tags to the page of an article.
 */
final class ArticlePage
{
	public static function addTags(string $contentType, string $html, Page $page): string
	{
		$head = $page->content()->get(ArticleWriter::HEAD_FIELD);

		if ($contentType !== 'html' || $head->isEmpty()) {
			return $html;
		}

		$data = Json::decode($head->value());
		$meta = Settings::load($page->kirby())->addMetaTags ? self::meta($page, $data) : [];

		return (new PageTags($page->url(), $meta, $data['jsonLd'] ?? ''))->addTo($html);
	}

	/**
	 * @param array<string, string> $data
	 * @return array<string, string>
	 */
	private static function meta(Page $page, array $data): array
	{
		$image = isset($data['image']) ? $page->file($data['image']) : null;
		$description = $data['description'] ?? '';

		return [
			'description' => $description,
			'og:type' => 'article',
			'og:title' => $data['title'] ?? $page->title()->value(),
			'og:description' => $description,
			'og:url' => $page->url(),
			'og:image' => $image?->url() ?? '',
			'og:image:alt' => $image?->content()->get('alt')->value() ?? '',
			'twitter:card' => $image ? 'summary_large_image' : '',
		];
	}
}
