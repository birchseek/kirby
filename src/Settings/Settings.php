<?php

namespace BirchSeek\Kirby\Settings;

use Kirby\Cms\App;
use Kirby\Data\Json;
use Kirby\Filesystem\F;

/**
 * What the admin saved in the Panel. The file is next to the Kirby license, which the web server does not give out.
 */
final readonly class Settings
{
	/**
	 * @param array<string, string> $fields The field names by role, for the fields that the admin set
	 */
	public function __construct(
		#[\SensitiveParameter]
		public string $secret = '',
		public string $parent = '',
		public string $template = '',
		public Status $status = Status::Draft,
		public string $author = '',
		public bool $addMetaTags = true,
		public array $fields = []
	) {}

	public static function load(App $kirby): self
	{
		$data = is_file(self::file($kirby)) ? Json::read(self::file($kirby)) : [];

		return new self(
			$data['secret'] ?? '',
			$data['parent'] ?? '',
			$data['template'] ?? '',
			Status::tryFrom($data['status'] ?? '') ?? Status::Draft,
			$data['author'] ?? '',
			$data['addMetaTags'] ?? true,
			$data['fields'] ?? []
		);
	}

	public function save(App $kirby): void
	{
		$file = self::file($kirby);

		if (!F::write($file, Json::encode($this))) {
			throw new \RuntimeException('The folder site/config is not writable.');
		}

		chmod($file, 0600);
	}

	private static function file(App $kirby): string
	{
		return $kirby->root('config') . '/.birchseek.json';
	}
}
