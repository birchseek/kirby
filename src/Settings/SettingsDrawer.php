<?php

namespace BirchSeek\Kirby\Settings;

use BirchSeek\Kirby\Article\FieldMap;
use BirchSeek\Kirby\Webhook\DeliveryLog;
use BirchSeek\Kirby\Webhook\Endpoint;
use Kirby\Cms\App;
use Kirby\Cms\Page;
use Kirby\Exception\InvalidArgumentException;
use Kirby\Exception\PermissionException;
use Kirby\Toolkit\HtmlString;

/**
 * The settings in the Panel: a menu entry for admins that opens a drawer.
 */
final class SettingsDrawer
{
	private const FIELD_PREFIX = 'field_';

	/**
	 * @return array<string, mixed>
	 */
	public static function area(App $kirby): array
	{
		return [
			'label'   => 'BirchSeek',
			'icon'    => 'birchseek',
			'menu'    => $kirby->user()?->isAdmin() ?? false,
			'drawer'  => 'birchseek/settings',
			'drawers' => [
				'birchseek/settings' => [
					// Kirby binds these to its own class, where "self" is another one.
					'load'   => fn (): array => SettingsDrawer::load($kirby),
					'submit' => fn (): bool => SettingsDrawer::submit($kirby),
				],
			],
		];
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function load(App $kirby): array
	{
		self::requireAdmin($kirby);
		$settings = Settings::load($kirby);

		return [
			'component' => 'k-form-drawer',
			'props' => [
				'title'  => 'BirchSeek',
				'icon'   => 'birchseek',
				'fields' => self::fields($kirby, $settings),
				'value'  => [
					'secret'      => '',
					'parent'      => $settings->parent,
					'template'    => $settings->template,
					'status'      => $settings->status->value,
					'author'      => $settings->author,
					'addMetaTags' => $settings->addMetaTags,
				] + self::withPrefix($settings->fields),
			],
		];
	}

	public static function submit(App $kirby): bool
	{
		self::requireAdmin($kirby);
		$input = $kirby->request()->body()->toArray();
		$text = static fn (string $key): string => is_string($input[$key] ?? null) ? trim($input[$key]) : '';

		$settings = new Settings(
			$text('secret') ?: Settings::load($kirby)->secret,
			$text('parent'),
			$text('template'),
			Status::tryFrom($text('status')) ?? Status::Draft,
			$text('author'),
			filter_var($input['addMetaTags'] ?? false, FILTER_VALIDATE_BOOL),
			array_filter(array_combine(
				FieldMap::ROLES,
				array_map(static fn (string $role): string => $text(self::FIELD_PREFIX . $role), FieldMap::ROLES)
			))
		);

		try {
			FieldMap::forNewPage($kirby, $settings)->check();
		} catch (SetupError $e) {
			throw new InvalidArgumentException(message: $e->getMessage());
		}

		$settings->save($kirby);

		return true;
	}

	/**
	 * @param array<string, string> $names
	 * @return array<string, string>
	 */
	private static function withPrefix(array $names): array
	{
		return array_combine(array_map(static fn (string $role): string => self::FIELD_PREFIX . $role, array_keys($names)), $names);
	}

	private static function requireAdmin(App $kirby): void
	{
		if ($kirby->user()?->isAdmin() !== true) {
			throw new PermissionException(message: 'Only an admin can change the BirchSeek settings.');
		}
	}

	/**
	 * @return array<string, array<string, mixed>>
	 */
	private static function fields(App $kirby, Settings $settings): array
	{
		$fields = [
			'connect' => [
				'type' => 'info',
				'label' => t('birchseek.connect'),
				'text' => self::html(
					'<ol><li>' . t('birchseek.step1') . '<br><code>' . esc(Endpoint::url($kirby)) . '</code></li>'
					. '<li>' . t('birchseek.step2') . '</li><li>' . t('birchseek.step3') . '</li></ol>'
				),
			],
			'secret' => [
				'type' => 'password',
				'label' => t('birchseek.secret'),
				'placeholder' => $settings->secret === '' ? 'whsec_…' : t('birchseek.secret.saved'),
				'autocomplete' => 'new-password',
				'counter' => false,
			],
			'last' => [
				'type' => 'info',
				'theme' => 'none',
				'label' => t('birchseek.last'),
				'text' => self::html(esc(self::lastDelivery($kirby))),
			],
			'articles' => ['type' => 'headline', 'label' => t('birchseek.articles')],
			'parent' => [
				'type' => 'select',
				'label' => t('birchseek.parent'),
				'width' => '1/2',
				'placeholder' => t('birchseek.parent.site'),
				'options' => self::parentOptions($kirby),
			],
			'template' => [
				'type' => 'select',
				'label' => t('birchseek.template'),
				'width' => '1/2',
				'required' => true,
				'options' => self::templateOptions($kirby),
			],
			'status' => [
				'type' => 'select',
				'label' => t('birchseek.status'),
				'width' => '1/2',
				'empty' => false,
				'options' => array_map(
					static fn (Status $status): array => [
						'value' => $status->value,
						'text' => t('page.status.' . $status->value),
					],
					Status::cases()
				),
			],
			'author' => [
				'type' => 'select',
				'label' => t('birchseek.author'),
				'width' => '1/2',
				'options' => $kirby->users()->values(static fn ($user): array => [
					'value' => $user->id(),
					'text' => $user->nameOrEmail()->value(),
				]),
			],
			'addMetaTags' => [
				'type' => 'toggle',
				'label' => t('birchseek.metaTags'),
				'text' => [t('off'), t('on')],
				'help' => t('birchseek.metaTags.help'),
			],
			'names' => ['type' => 'headline', 'label' => t('birchseek.fields')],
			'help' => ['type' => 'info', 'theme' => 'none', 'text' => t('birchseek.fields.help')],
		];

		foreach (FieldMap::ROLES as $role) {
			$fields[self::FIELD_PREFIX . $role] = [
				'type' => 'text',
				'label' => t("birchseek.$role"),
				'width' => '1/2',
				'counter' => false,
			];
		}

		return array_map(static fn (array $field): array => $field + ['width' => '1/1'], $fields);
	}

	/**
	 * The pages of the first level, and each other page that has subpages.
	 *
	 * @return list<array{value: string, text: string}>
	 */
	private static function parentOptions(App $kirby): array
	{
		return $kirby->site()->index()
			->filter(static fn (Page $page): bool => $page->depth() === 1 || $page->hasChildren() || $page->hasDrafts())
			->values(static fn (Page $page): array => [
				'value' => $page->id(),
				'text' => $page->title()->value() . ' (' . $page->id() . ')',
			]);
	}

	/**
	 * @return list<array{value: string, text: string}>
	 */
	private static function templateOptions(App $kirby): array
	{
		return array_map(
			static fn (string $name): array => ['value' => $name, 'text' => $name],
			$kirby->blueprints()
		);
	}

	/**
	 * Kirby 6 escapes each text that is not marked as HTML. Kirby 5 has no such mark.
	 */
	private static function html(string $html): string|HtmlString
	{
		return class_exists(HtmlString::class) ? new HtmlString($html) : $html;
	}

	private static function lastDelivery(App $kirby): string
	{
		$delivery = DeliveryLog::for($kirby)->latest();

		if (!$delivery) {
			return t('birchseek.last.none');
		}

		$result = $delivery['accepted']
			? t('birchseek.last.' . $delivery['result']['status'])
			: t('birchseek.last.failed') . ' ' . $delivery['result']['error'];

		return date('Y-m-d H:i', $delivery['received']) . ", {$delivery['title']}. $result";
	}
}
