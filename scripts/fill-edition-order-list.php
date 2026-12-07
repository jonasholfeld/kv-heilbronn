<?php

/**
 * Fills the new field „Kaufbare Editionen“ (`editionen`, tab „Bestellung“ of
 * the editions) from the gallery: until now every gallery image was a
 * selectable edition #1, #2, … in the order form. Editions whose list is
 * already filled are skipped.
 *
 * Also fills unsaved Panel changes of a page (Kirby keeps them as their own
 * version), so saving them later doesn't empty the list again.
 *
 *   php scripts/fill-edition-order-list.php            # shows what would be done
 *   php scripts/fill-edition-order-list.php --write    # saves it
 */

declare(strict_types=1);

use Kirby\Cms\App;
use Kirby\Cms\Language;
use Kirby\Cms\Page;
use Kirby\Content\VersionId;
use Kirby\Data\Yaml;

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/kirby/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This script must be run from the command line.\n");
    exit(1);
}

$write = in_array('--write', $argv, true);

$kirby = new App();
$kirby->impersonate('kirby');

// `editionen` is not translated: it lives in the default language only
$language = $kirby->defaultLanguage() ?? Language::ensure('default');

$shop = $kirby->site()->find('shop');
if (!$shop instanceof Page) {
    fwrite(STDERR, "Shop page not found.\n");
    exit(1);
}

$filled  = 0;
$skipped = 0;

foreach ($shop->childrenAndDrafts()->filterBy('intendedTemplate', 'edition') as $page) {
    foreach ([VersionId::latest(), VersionId::changes()] as $versionId) {
        $version = $page->version($versionId);
        if (!$version->exists($language)) {
            continue;
        }

        $fields = $version->read($language) ?? [];
        if (trim((string)($fields['editionen'] ?? '')) !== '') {
            $skipped++;
            continue;
        }

        // Same images as before: the gallery's images, numbered in its order
        $galerie  = Yaml::decode((string)($fields['galerie'] ?? ''));
        $editions = [];
        foreach ($galerie as $id) {
            $file = $page->kirby()->file($id, $page) ?? $page->file($id);
            if ($file === null || $file->type() !== 'image') {
                continue;
            }
            $editions[] = [
                'nummer' => (string)(count($editions) + 1),
                'bild'   => [$id],
            ];
        }

        if ($editions === []) {
            continue;
        }

        echo sprintf("%s (%s): %d Editionen\n", $page->id(), $versionId, count($editions));
        $filled++;

        if ($write) {
            $page->storage()->update(
                versionId: $versionId,
                language: $language,
                fields: [...$fields, 'editionen' => Yaml::encode($editions)]
            );
        }
    }
}

if ($write && $filled > 0) {
    $kirby->cache('pages')->flush();
}

echo "\n{$filled} Version(en) " . ($write ? 'gefüllt' : 'würden gefüllt') . ", {$skipped} schon gefüllt.\n";
if (!$write && $filled > 0) {
    echo "Mit --write speichern.\n";
}
