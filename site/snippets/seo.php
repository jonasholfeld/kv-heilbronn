<?php
/**
 * Meta tags for search engines and link previews (plugin kv-seo)
 *
 * @var string $title the document title
 */

$kirby       = kirby();
$siteTitle   = $site->title()->or('Kunstverein Heilbronn')->value();
$description = $page->kvSeoDescription();
$image       = $page->kvSeoImage();
$indexable   = kvSeoIsProduction() && $page->kvSeoIndexable();
$language    = $kirby->language();
$locale      = str_replace('-', '_', $language?->locale(LC_ALL) ?? 'de_DE');
?>
<?php if ($description !== ''): ?>
  <meta name="description" content="<?= esc($description) ?>">
<?php endif ?>
<?php if (!$indexable): ?>
  <meta name="robots" content="noindex, follow">
<?php endif ?>
<?php if ($page->kvSeoIndexable()): ?>
  <link rel="canonical" href="<?= $page->url() ?>">
<?php foreach ($kirby->languages() as $alternate): ?>
  <link rel="alternate" hreflang="<?= $alternate->code() ?>" href="<?= $page->url($alternate->code()) ?>">
<?php endforeach ?>
  <link rel="alternate" hreflang="x-default" href="<?= $page->url($kirby->defaultLanguage()->code()) ?>">
<?php endif ?>
  <meta property="og:site_name" content="<?= esc($siteTitle) ?>">
  <meta property="og:title" content="<?= esc($page->isHomePage() ? $siteTitle : $page->title()->value()) ?>">
<?php if ($description !== ''): ?>
  <meta property="og:description" content="<?= esc($description) ?>">
<?php endif ?>
  <meta property="og:url" content="<?= $page->url() ?>">
  <meta property="og:type" content="<?= $page->isHomePage() ? 'website' : 'article' ?>">
  <meta property="og:locale" content="<?= esc($locale) ?>">
<?php if ($image && $image->isResizable()): ?>
<?php $shareImage = $image->thumb(['width' => 1200, 'height' => 630, 'crop' => true, 'format' => 'jpg']) ?>
  <meta property="og:image" content="<?= $shareImage->url() ?>">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
<?php if ($image->alt()->isNotEmpty()): ?>
  <meta property="og:image:alt" content="<?= esc($image->alt()->value()) ?>">
<?php endif ?>
  <meta name="twitter:card" content="summary_large_image">
<?php endif ?>
<?php
// Structured data: the Kunstverein on the homepage, exhibitions as events
$organization = [
    '@type' => 'Organization',
    'name'  => $siteTitle,
    'url'   => $site->url(),
];
$jsonLd = null;
if ($page->isHomePage()) {
    $jsonLd = ['@context' => 'https://schema.org'] + $organization;
} elseif ($page->intendedTemplate()->name() === 'ausstellung' && $page->startdatum()->isNotEmpty()) {
    $jsonLd = array_filter([
        '@context'    => 'https://schema.org',
        '@type'       => 'ExhibitionEvent',
        'name'        => trim(($page->kuenstler()->isNotEmpty() ? $page->kuenstler()->value() . ': ' : '') . $page->title()->value()),
        'url'         => $page->url(),
        'description' => $description ?: null,
        'startDate'   => $page->startdatum()->toDate('Y-m-d'),
        'endDate'     => $page->enddatum()->isNotEmpty() ? $page->enddatum()->toDate('Y-m-d') : null,
        'image'       => $image?->isResizable() ? $image->thumb(['width' => 1200])->url() : null,
        'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
        'location'    => ['@type' => 'Place', 'name' => $siteTitle, 'address' => $site->adresse()->isNotEmpty() ? trim(preg_replace('/\s+/', ' ', $site->adresse()->value())) : 'Heilbronn'],
        'organizer'   => $organization,
    ]);
}
?>
<?php if ($jsonLd): ?>
  <script type="application/ld+json"><?= json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<?php endif ?>
