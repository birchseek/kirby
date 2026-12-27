<?php

namespace BirchSeek\Kirby\Article;

use BirchSeek\Kirby\Settings\Settings;
use BirchSeek\Kirby\Settings\SetupError;
use Kirby\Cms\App;
use Kirby\Cms\Page;

/**
 * Finds the field of a blueprint for each part of an article: the one from the settings, or else one with a usual name.
 */
final readonly class FieldMap
{
	private const NAMES = [
		'body' => ['text', 'body', 'content', 'article', 'blocks'],
		'excerpt' => ['excerpt', 'intro', 'summary', 'teaser', 'subheading'],
		'image' => ['cover', 'image', 'featuredimage', 'coverimage', 'hero', 'thumbnail'],
		'tags' => ['tags', 'topics', 'keywords'],
		'author' => ['author', 'authors'],
		'date' => ['date', 'published', 'publishedat'],
		'seoTitle' => ['metatitle', 'seotitle', 'meta_title', 'seo_title'],
		'seoDescription' => ['metadescription', 'seodescription', 'meta_description', 'seo_description'],
	];

	private const TYPES = [
		'body' => ['textarea', 'markdown', 'blocks'],
		'excerpt' => ['text', 'textarea', 'writer'],
		'image' => ['files', 'filepicker'],
		'tags' => ['tags'],
		'author' => ['users', 'userpicker', 'text'],
		'date' => ['date'],
		'seoTitle' => ['text', 'textarea'],
		'seoDescription' => ['text', 'textarea'],
	];

	public const ROLES = ['body', 'excerpt', 'image', 'tags', 'author', 'date', 'seoTitle', 'seoDescription'];

	/**
	 * @param array<string, array<string, mixed>> $fields The fields of the blueprint by lowercase name
	 * @param array<string, string> $selected The field names from the settings by role
	 */
	public function __construct(private array $fields, private array $selected) {}

	public static function forPage(Page $page, Settings $settings): self
	{
		return new self(array_change_key_case($page->blueprint()->fields()), $settings->fields);
	}

	/**
	 * @throws SetupError
	 */
	public static function forNewPage(App $kirby, Settings $settings): self
	{
		if ($settings->parent !== '' && !$kirby->page($settings->parent)) {
			throw new SetupError('The parent page in the BirchSeek settings does not exist.');
		}

		if (!in_array($settings->template, $kirby->blueprints(), true)) {
			throw new SetupError('Select a template in the BirchSeek settings.');
		}

		return self::forPage(Page::factory([
			'slug' => 'birchseek',
			'template' => $settings->template,
			'model' => $settings->template,
		]), $settings);
	}

	/**
	 * @throws SetupError
	 */
	public function check(): void
	{
		foreach ($this->selected as $role => $name) {
			if (!$this->find($role)) {
				$types = implode(', ', self::TYPES[$role]);
				throw new SetupError("The template has no field \"$name\" of one of these types: $types.");
			}
		}

		$this->body();
	}

	/**
	 * @return array{name: string, type: string, uploads?: array{template?: string}|string}
	 * @throws SetupError
	 */
	public function body(): array
	{
		return $this->find('body')
			?? throw new SetupError('The template has no field for the text. Type the name of a textarea or blocks field in the BirchSeek settings.');
	}

	/**
	 * @return array{name: string, type: string, uploads?: array{template?: string}|string}|null
	 */
	public function find(string $role): ?array
	{
		$names = isset($this->selected[$role]) ? [strtolower($this->selected[$role])] : self::NAMES[$role];

		foreach ($names as $name) {
			$type = $this->fields[$name]['type'] ?? '';

			if (in_array($type, self::TYPES[$role], true)) {
				return ['name' => $name, 'type' => $type] + $this->fields[$name];
			}
		}

		return null;
	}
}
