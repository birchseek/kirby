# Kirby plugin directory

The rules were read on 2026-12-28: https://getkirby.com/docs/guide/plugins/publishing. The directory takes a mail
with the repository and a 2:1 cover image. It reads the versions from `composer.json`. No published rule allows or
forbids a plugin for a paid service. The description names the paid plan.

| Field | Text |
| --- | --- |
| Name | BirchSeek |
| Plugin ID | birchseek/birchseek |
| Composer package | birchseek/kirby-birchseek |
| Description | Saves articles from BirchSeek as Kirby pages, with images, tags, SEO fields and structured data. Needs a paid BirchSeek plan. |
| Kirby versions | 5 and 6 (`extra.kirby.compatible`) |
| Repository | https://github.com/birchseek/kirby |
| GitHub topics | kirby-plugin, kirby-cms, kirby5, kirby6 |
| License | MIT |
| Support | https://github.com/birchseek/kirby/issues, contact@birchseek.com |
| Cover | `cover.png` (1600 x 800) |
| Screenshots | `screenshot-1-settings.png`, `screenshot-2-page.png`, `screenshot-3-site.png` (1440 x 900) |

### Mail to support@getkirby.com

Subject: `Plugin directory: BirchSeek`

> Hi,
>
> Please add our plugin to the directory: https://github.com/birchseek/kirby
>
> It receives articles from BirchSeek through a signed webhook and saves them as pages, in the template and fields
> that you select in the Panel. It supports Kirby 5 and 6. The plugin is MIT and costs nothing. The BirchSeek
> service needs a paid plan.
>
> The cover image is attached.

### Privacy

The plugin sends no data about the site or its visitors to BirchSeek. The answer to a delivery has the ID, the
status and the address of the page. It gets images from api.birchseek.com and makes no other external request.

### Release notes

First version, for Kirby 5 and 6.

## Test without an account

Click **BirchSeek** in the Panel menu, type `whsec_test` as the secret, select a template and save. In the
Starterkit, use the parent page `notes` and the template `note`.

```sh
git clone https://github.com/birchseek/integrations && cd integrations
node tools/deliver.mjs --url https://YOUR-SITE/birchseek/deliver --secret whsec_test --event article
```

## Steps

1. Packagist: submit `https://github.com/birchseek/kirby`. The tag `1.0.0` gives the version.
2. Send the mail above from contact@birchseek.com, with `cover.png`.
3. If you want, announce the plugin in the plugins category of https://forum.getkirby.com.

## Package

Packagist and GitHub build the package from the tag. To build the ZIP file `dist/birchseek-1.0.0.zip` yourself:

```sh
mkdir -p dist && git archive --format=zip --prefix=birchseek/ --output=dist/birchseek-1.0.0.zip 1.0.0
```
