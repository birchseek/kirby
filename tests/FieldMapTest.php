<?php

namespace BirchSeek\Kirby\Tests;

use BirchSeek\Kirby\Article\FieldMap;
use BirchSeek\Kirby\Settings\SetupError;
use PHPUnit\Framework\TestCase;

final class FieldMapTest extends TestCase
{
	private const FIELDS = [
		'text' => ['type' => 'info'],
		'body' => ['type' => 'blocks'],
		'tags' => ['type' => 'tags'],
		'story' => ['type' => 'textarea'],
	];

	public function testFindsAFieldByNameAndType(): void
	{
		$map = new FieldMap(self::FIELDS, []);

		self::assertSame('body', $map->body()['name']);
		self::assertSame('tags', $map->find('tags')['name'] ?? null);
		self::assertNull($map->find('image'));
	}

	public function testTheSettingWins(): void
	{
		self::assertSame('story', (new FieldMap(self::FIELDS, ['body' => 'Story']))->body()['name']);
	}

	public function testNamesTheFieldThatDoesNotFit(): void
	{
		$this->expectException(SetupError::class);
		$this->expectExceptionMessage('"story"');
		(new FieldMap(self::FIELDS, ['image' => 'story']))->check();
	}

	public function testNeedsAFieldForTheText(): void
	{
		$this->expectException(SetupError::class);
		(new FieldMap(['title' => ['type' => 'text']], []))->check();
	}
}
