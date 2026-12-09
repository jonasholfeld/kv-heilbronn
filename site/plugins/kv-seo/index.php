<?php

// Search engines and link previews: meta tags (snippet `seo`), sitemap.xml,
// robots.txt and the redirects from the old WordPress site's URLs.

use Kirby\Cms\App;
use Kirby\Cms\Page;
use Kirby\Cms\Response;
use Kirby\Toolkit\Str;

// Only this host may be indexed; copies (Uberspace, test subdomains) get
// noindex and a robots.txt that disallows everything
const KV_SEO_PRODUCTION_HOST = 'kunstverein-heilbronn.de';

// Pages that are not shown on their own: kept out of the sitemap, noindex
const KV_SEO_HIDDEN_TEMPLATES = ['error', 'suche', 'termin', 'home'];

function kvSeoIsProduction(): bool
{
    return parse_url(site()->url(), PHP_URL_HOST) === KV_SEO_PRODUCTION_HOST;
}

// Plain text of a field: writer/textarea (HTML or KirbyText) or blocks
function kvSeoFieldText(Page $page, string $field): string
{
    $value = $page->content()->get($field);
    if ($value->isEmpty()) {
        return '';
    }
    $raw = trim($value->value());
    $html = str_starts_with($raw, '[') ? $value->toBlocks()->toHtml() : $value->kirbytext()->value();
    // „for english version please scroll down“ and the like
    $html = preg_replace('#<p>\s*(<em>)?\s*for english version[^<]*(</em>)?\s*</p>#i', '', $html);
    $text = html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '<br />', '</li>'], ' ', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return trim(preg_replace('/\s+/u', ' ', $text));
}

App::plugin('kv/seo', [
    'pageMethods' => [
        // Whether the page should be found by search engines
        'kvSeoIndexable' => function (): bool {
            /** @var Page $this */
            if ($this->isDraft() || in_array($this->intendedTemplate()->name(), KV_SEO_HIDDEN_TEMPLATES, true)) {
                return $this->isHomePage();
            }
            // Pages without a template of their own render the fallback
            return $this->template()->name() === $this->intendedTemplate()->name();
        },

        // Text for <meta name="description">: the page's own SEO text, else
        // the start of its main text, else the site's default
        'kvSeoDescription' => function (): string {
            /** @var Page $this */
            $own = $this->content()->get('metaDescription');
            if ($own->isNotEmpty()) {
                return Str::excerpt($own->value(), 300, true, ' …');
            }

            $text = '';
            foreach (['beschreibung', 'intro', 'impressum', 'kontakt', 'blockseditor'] as $field) {
                if ($text = kvSeoFieldText($this, $field)) {
                    break;
                }
            }

            $prefix = '';
            if ($this->intendedTemplate()->name() === 'ausstellung' || in_array($this->intendedTemplate()->name(), ['edition', 'katalog'], true)) {
                $artist = trim($this->content()->get('kuenstler')->value() ?? '');
                if ($artist !== '' && !str_contains($this->title()->value(), $artist)) {
                    $prefix = $artist . ': ' . $this->title()->value() . '. ';
                }
            }

            $description = trim($prefix . $text);
            if ($description === '') {
                $default = site()->content()->get('metaDescription')->value() ?? '';
                if ($default !== '') {
                    return Str::excerpt($default, 300, true, ' …');
                }
                // Until a default is entered in the Panel (Website → Einstellungen)
                $siteTitle = site()->title()->or('Kunstverein Heilbronn')->value();
                $about = kirby()->language()?->code() === 'en'
                    ? 'Exhibitions, events, art trips, editions and catalogues.'
                    : 'Ausstellungen, Termine, Kunstreisen, Editionen und Kataloge.';
                return $this->isHomePage()
                    ? $siteTitle . ': ' . $about
                    : $this->title()->value() . ' – ' . $siteTitle . '. ' . $about;
            }
            return Str::excerpt($description, 160, true, ' …');
        },

        // Image for link previews (Open Graph)
        'kvSeoImage' => function () {
            /** @var Page $this */
            $content = $this->content();
            foreach (['shareImage', 'titelbild', 'galerie', 'homepageimages', 'gallery'] as $field) {
                $file = $content->get($field)->toFiles()->filterBy('type', 'image')->first();
                if ($file) {
                    return $file;
                }
            }
            return $this->images()->first() ?? site()->content()->get('shareImage')->toFile();
        },
    ],

    'routes' => [
        [
            // Browsers ask for it on their own: the favicon set in the Panel
            'pattern' => 'favicon.ico',
            'action'  => function () {
                $favicon = site()->content()->get('favicon')->toFile();
                if (!$favicon) {
                    return new Response('', 'image/x-icon', 204);
                }
                return go($favicon->isResizable() && $favicon->extension() !== 'ico' ? $favicon->crop(32, 32)->url() : $favicon->url(), 302);
            },
        ],
        [
            'pattern' => 'robots.txt',
            'action'  => function () {
                $lines = ['User-agent: *'];
                if (kvSeoIsProduction()) {
                    $lines[] = 'Disallow: /panel';
                    $lines[] = 'Disallow: /api';
                    $lines[] = '';
                    $lines[] = 'Sitemap: ' . url('sitemap.xml');
                } else {
                    $lines[] = 'Disallow: /';
                }
                return new Response(implode("\n", $lines) . "\n", 'text/plain');
            },
        ],
        [
            'pattern' => 'sitemap.xml',
            'action'  => function () {
                $kirby = kirby();
                $languages = $kirby->languages();
                $pages = site()->index()->filter(fn ($page) => $page->kvSeoIndexable());

                $xml = ['<?xml version="1.0" encoding="UTF-8"?>'];
                $xml[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">';
                foreach ($pages as $page) {
                    foreach ($languages as $language) {
                        $xml[] = '  <url>';
                        $xml[] = '    <loc>' . esc($page->url($language->code())) . '</loc>';
                        $xml[] = '    <lastmod>' . $page->modified('Y-m-d', 'date') . '</lastmod>';
                        foreach ($languages as $alternate) {
                            $xml[] = '    <xhtml:link rel="alternate" hreflang="' . $alternate->code() . '" href="' . esc($page->url($alternate->code())) . '"/>';
                        }
                        $xml[] = '    <xhtml:link rel="alternate" hreflang="x-default" href="' . esc($page->url($kirby->defaultLanguage()->code())) . '"/>';
                        $xml[] = '  </url>';
                    }
                }
                $xml[] = '</urlset>';
                return new Response(implode("\n", $xml), 'application/xml');
            },
        ],
        [
            // Old WordPress URLs (see redirects.php). Anything that is not one
            // of them goes on to the normal page routing.
            'pattern' => '(:all)',
            'action'  => function (string $path = '') {
                $path = trim($path, '/');
                $redirects = require __DIR__ . '/redirects.php';

                // Shortlinks: /?p=123, /?page_id=123
                $query = kirby()->request()->query();
                if ($path === '' && ($id = $query->get('p') ?? $query->get('page_id'))) {
                    $target = kvSeoPageByWordpressId((string)$id)?->url();
                    $target ??= isset($redirects['ids'][(int)$id]) ? url($redirects['ids'][(int)$id]) : site()->url();
                    return go($target, 301);
                }

                if ($path === '') {
                    return $this->next();
                }

                // A page without language code (/suche?q=…): Kirby would send
                // it to the German version without the query, so keep it here
                if ($page = page($path)) {
                    $queryString = $query->toString();
                    return go($page->url(kirby()->defaultLanguage()->code()) . ($queryString !== '' ? '?' . $queryString : ''), 302);
                }

                $target = $redirects['paths'][$path] ?? null;
                if (is_int($target)) {
                    $target = kvSeoPageByWordpressId((string)$target)?->url();
                } elseif (is_string($target)) {
                    $target = url($target);
                }

                if ($target === null) {
                    foreach ($redirects['gone'] as $pattern) {
                        if (preg_match($pattern, $path)) {
                            return new Response('Gone', 'text/plain', 410);
                        }
                    }
                    foreach ($redirects['prefixes'] as $prefix => $to) {
                        if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                            $target = url($to);
                            break;
                        }
                    }
                }

                return $target ? go($target, 301) : $this->next();
            },
        ],
    ],
]);

// The page imported from a WordPress post (field „Wordpressid“, also the
// number at the start of the slug)
function kvSeoPageByWordpressId(string $id): ?Page
{
    if (!ctype_digit($id)) {
        return null;
    }
    return site()->index()->filter(
        fn ($page) => $page->content('de')->get('wordpressid')->value() === $id
            || str_starts_with($page->slug('de'), $id . '-')
    )->first();
}
