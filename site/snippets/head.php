<!doctype html>
<html lang="<?= kirby()->languageCode() ?? 'de' ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $page->isHomePage() ? $site->title()->or('Kunstverein Heilbronn')->esc() : $page->title()->esc() . ' | ' . $site->title()->or('Kunstverein Heilbronn')->esc() ?></title>
  <?php if ($favicon = $site->favicon()->toFile()): ?>
    <?php if ($favicon->extension() === 'svg' || $favicon->extension() === 'ico'): ?>
  <link rel="icon" href="<?= $favicon->url() ?>"<?= $favicon->extension() === 'svg' ? ' type="image/svg+xml"' : '' ?>>
    <?php else: ?>
  <link rel="icon" type="image/png" sizes="32x32" href="<?= $favicon->crop(32, 32)->url() ?>">
  <link rel="icon" type="image/png" sizes="192x192" href="<?= $favicon->crop(192, 192)->url() ?>">
  <link rel="apple-touch-icon" sizes="180x180" href="<?= $favicon->crop(180, 180)->url() ?>">
    <?php endif ?>
  <?php endif ?>
  <?php snippet('vite', ['entry' => 'src/js/main.js']) ?>
</head>
<?php
$textModeClass = '';
if($page->template() == 'ausstellung' && $page->galerie()->toFiles()->count() < 4) {
    $textModeClass = 'text-mode';
}
$colorPage = $colorPage ?? ($page->color()->isEmpty() ? '#dce0e3' : $page->color()->value());
$whiteFontClass = '';
if($page->template() == 'ausstellung' && $page->whiteFont()->toBool()) {
    $whiteFontClass = 'white-font';
}
?>
<body class="pre-init <?= $textModeClass ?> <?= $whiteFontClass ?> <?= $page->isHomePage() ? 'home-body-class' :  $page->template() ?>" style="--colorPage: <?= $colorPage ?>">
