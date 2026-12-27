<?php

namespace BirchSeek\Kirby\Article;

use BirchSeek\Kirby\Media\ImageLibrary;
use BirchSeek\Kirby\Settings\Settings;
use BirchSeek\Kirby\Settings\SetupError;
use BirchSeek\Kirby\Settings\Status;
use Kirby\Cms\App;
use Kirby\Cms\File;
use Kirby\Cms\Page;
use Kirby\Data\Json;
use Kirby\Data\Yaml;
use Kirby\Exception\Exception as KirbyException;
use Kirby\Toolkit\Str;

/**
 * Creates and updates the page of an article.
 */
final readonly class ArticleWriter
{
	public const ID_FIELD = 'birchseekid';

	public const HEAD_FIELD = 'birchseekhead';

	public function __construct(private App $kirby, private Settings $settings, private ImageLibrary $images) {}

	/**
	 * @throws SetupError
	 */
	public function check(): void
	{
		FieldMap::forNewPage($this->kirby, $this->settings)->check();
	}

	/**
	 * @return array{id: string, status: string, url: string}
	 */
	public function write(Article $article): array
	{
		return $this->kirby->impersonate('kirby', function () use ($article): array {
			$page = $this->find($article->id);
			$page = $page ? $this->update($page, $article) : $this->create($article);

			return [
				'id' => $page->uuid()?->toString() ?? $page->id(),
				'status' => $page->isDraft() ? 'draft' : 'published',
				'url' => $page->url(),
			];
		});
	}

	private function find(string $articleId): ?Page
	{
		$isArticle = static fn (Page $page): bool => $page->content(self::language())->get(self::ID_FIELD)->value() === $articleId;
		$parent = $this->settings->parent === '' ? $this->kirby->site() : $this->kirby->page($this->settings->parent);

		// A person can move the page.
		return $parent?->childrenAndDrafts()->filter($isArticle)->first()
			?? $this->kirby->site()->index(true)->filter($isArticle)->first();
	}

	private function create(Article $article): Page
	{
		$this->check();
		$parent = $this->kirby->page($this->settings->parent);
		$taken = ($parent ?? $this->kirby->site())->childrenAndDrafts()->pluck('slug');
		$base = Str::slug($article->slug);

		for ($slug = $base, $number = 2; in_array($slug, $taken, true); $number++) {
			$slug = "$base-$number";
		}

		$page = Page::create([
			'parent' => $parent,
			'slug' => $slug,
			'template' => $this->settings->template,
			'content' => ['title' => $article->title, self::ID_FIELD => $article->id] + $this->newContent($article),
		]);

		try {
			$page = $this->update($page, $article);

			return $this->settings->status === Status::Draft ? $page : $page->changeStatus($this->settings->status->value);
		} catch (\Throwable $e) {
			// Without this, the next try finds the page and leaves it a draft.
			$this->kirby->page($page->id())?->delete(true);

			throw $e instanceof KirbyException ? new SetupError($e->getMessage(), previous: $e) : $e;
		}
	}

	/**
	 * Only for a new page. A person can change these later.
	 *
	 * @return array<string, string>
	 */
	private function newContent(Article $article): array
	{
		$map = FieldMap::forNewPage($this->kirby, $this->settings);
		$content = [];

		if ($field = $map->find('date')) {
			$content[$field['name']] = date('Y-m-d H:i:s', $article->publishedAt);
		}

		if ($article->tags && $field = $map->find('tags')) {
			$content[$field['name']] = implode(', ', str_replace(',', '', $article->tags));
		}

		if (($author = $this->kirby->user($this->settings->author)) && $field = $map->find('author')) {
			$content[$field['name']] = $field['type'] === 'text'
				? $author->nameOrEmail()->value()
				: Yaml::encode([$author->uuid()?->toString() ?? $author->id()]);
		}

		return $content;
	}

	/**
	 * What each delivery replaces.
	 */
	private function update(Page $page, Article $article): Page
	{
		$map = FieldMap::forPage($page, $this->settings);
		$imageField = $map->find('image');
		$cover = $this->copy($page, $article, $article->imageUrl, $article->imageAlt, $imageField['uploads'] ?? null);
		$content = [
			'title' => $article->title,
			$map->body()['name'] => $this->body($page, $article, $map->body()),
			self::HEAD_FIELD => Json::encode(array_filter([
				'title' => $article->seoTitle,
				'description' => $article->description,
				'image' => $cover?->filename(),
				'jsonLd' => $article->jsonLd,
			])),
		];

		$texts = [
			'excerpt' => $article->excerpt,
			'seoTitle' => $article->seoTitle,
			'seoDescription' => $article->description,
		];

		foreach (array_filter($texts) as $role => $text) {
			if ($field = $map->find($role)) {
				$content[$field['name']] = $field['type'] === 'writer' ? esc($text) : $text;
			}
		}

		if ($cover && $imageField) {
			$content[$imageField['name']] = Yaml::encode([self::reference($cover)]);
		}

		return $page->update($content, self::language());
	}

	/**
	 * @param array<string, mixed> $field
	 */
	private function body(Page $page, Article $article, array $field): string
	{
		$copyImage = fn (string $url, string $alt): ?File => $this->copy($page, $article, $url, $alt, $field['uploads'] ?? null);

		return $field['type'] === 'blocks'
			? BlocksBody::convert($article->html, static function (string $url, string $alt) use ($copyImage): ?string {
				$file = $copyImage($url, $alt);

				return $file ? self::reference($file) : null;
			})
			: TextareaBody::convert($article->markdown, static fn (string $url, string $alt): ?string => $copyImage($url, $alt)?->filename());
	}

	/**
	 * @param array{template?: string}|string|null $uploads The upload settings of the field
	 */
	private function copy(Page $page, Article $article, string $url, string $alt, array|string|null $uploads): ?File
	{
		$template = is_array($uploads) ? ($uploads['template'] ?? null) : $uploads;

		return $this->images->copy($page, $url, $article->imageHashes[$url] ?? '', $alt, $template);
	}

	private static function reference(File $file): string
	{
		return $file->uuid()?->toString() ?? $file->filename();
	}

	/**
	 * Articles go into the main language of the site.
	 */
	private static function language(): ?string
	{
		return App::instance()->defaultLanguage()?->code();
	}
}
