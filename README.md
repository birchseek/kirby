# BirchSeek for Kirby

Receives articles from [BirchSeek](https://birchseek.com) and saves them as Kirby pages. BirchSeek writes SEO
articles and checks each claim against its source. Article delivery needs a paid BirchSeek plan.

Kirby 5 and 6, PHP 8.2 or later. Your site must use https.

![The settings in the Panel](https://raw.githubusercontent.com/birchseek/kirby/main/store/screenshot-1-settings.png)

## Install

```sh
composer require birchseek/kirby-birchseek
```

Or download the [ZIP file](https://github.com/birchseek/kirby/archive/refs/tags/1.0.1.zip) and put its content
in `site/plugins/birchseek`.

1. In the Panel, click **BirchSeek** in the menu and copy the endpoint URL. Only admins see this entry.
2. In BirchSeek, add a **Webhook** connector with that URL. BirchSeek shows a signing secret.
3. In Kirby, paste the secret, select the parent page and the template, and save.
4. In BirchSeek, click **Send a test**.

## What it saves

The plugin uses the fields that the blueprint of your template has. It finds them by name and type:

| BirchSeek | Field names | Field types |
| --- | --- | --- |
| Text | `text`, `body`, `content`, `article`, `blocks` | blocks, textarea, markdown |
| Excerpt | `excerpt`, `intro`, `summary`, `teaser`, `subheading` | text, textarea, writer |
| Featured image | `cover`, `image`, `featuredImage`, `coverImage`, `hero`, `thumbnail` | files, filepicker |
| Tags | `tags`, `topics`, `keywords` | tags |
| Author | `author`, `authors` | users, userpicker, text |
| Publish date | `date`, `published`, `publishedAt` | date |
| SEO title | `metaTitle`, `seoTitle`, `meta_title`, `seo_title` | text, textarea |
| SEO description | `metaDescription`, `seoDescription`, `meta_description`, `seo_description` | text, textarea |

The text from BirchSeek starts with the title as an h1. The plugin takes this heading out, because the
page already has the title. It keeps a different h1.

To use another field, type its name under **Fields**. Only the field for the text is necessary.

- Images are files of the page, with their alt text in the field `alt`. The upload template of the field is used.
- A YouTube video is a video block, or the youtube-nocookie.com player in a textarea.
- On a site with more than one language, articles go into the default language.

The plugin puts the structured data (JSON-LD) in the head of the page. Your templates need no change. It also
adds the meta description, the canonical link and the Open Graph tags that the page does not have. Turn off
**Add missing meta tags** to stop this. It does not change the `<title>` of the page: print your SEO title field
in the template.

New articles are drafts. Select another status to change this. When a required field of the template stays empty,
Kirby does not publish the page, and the settings show the error.

## Updates of an article

BirchSeek sends an article again after a refresh. The plugin then replaces the title, the text, the excerpt, the
images, the SEO fields and the structured data. It keeps the status, the author, the tags, the slug, the date and
each other field. When you delete the page, the next delivery makes it again.

The page keeps the BirchSeek article ID in `birchseekid`, and the data for the page head in `birchseekhead`.

## Security

- A request needs a valid HMAC-SHA256 signature that is not older than 5 minutes.
- The plugin downloads images from `api.birchseek.com` only: https, no redirects, 10 MB at most, and only WebP,
  PNG, JPEG, GIF or AVIF. It makes no other external request.
- `site/config/.birchseek.json` has the settings and the secret as plain text. Add it to `.gitignore`. The Panel
  does not show the saved secret.

The list of the last 100 deliveries is in `site/logs/birchseek`.

## Problems

**Last delivery** in the settings shows the result of the last article. The details are in the error log of PHP.

- `401`: the secret is not the one of this connector, or the clock of the server is wrong.
- An image still has an `api.birchseek.com` address: the copy failed. The next delivery tries again.

## Development

```sh
composer install
composer test
composer analyse
composer lint
```

To send a signed article to your site, use `tools/deliver.mjs` of
[birchseek/integrations](https://github.com/birchseek/integrations).

For a release, change the version in `composer.json` and `src/Webhook/Receiver.php`, and push a tag.

MIT.
