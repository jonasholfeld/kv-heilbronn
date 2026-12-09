<!doctype html>
<html lang="<?= kirby()->languageCode() ?? 'de' ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <script>
    // Browser zoom (Cmd +) as --zoom: every font-size is multiplied by it,
    // the layout (1rem = 1vw) is not, so zooming enlarges the text only.
    // Browsers don't expose the zoom level; in Chrome, Edge and Safari the
    // window width (screen px) divided by the viewport width (CSS px) is it.
    // Only values close to a zoom step count, anything else (a side panel,
    // docked dev tools) stays 1. Firefox scales both widths, there it stays 1
    // as well. Not on touch devices (pinch zoom). Same as the F-Stop site.
    (function () {
      var steps = [0.25, 0.33, 0.5, 0.67, 0.75, 0.8, 0.85, 0.9, 1, 1.1, 1.15, 1.25, 1.5, 1.75, 2, 2.5, 3, 4, 5]
      var fine = matchMedia('(hover: hover) and (pointer: fine)')
      function update() {
        var zoom = 1
        if (fine.matches && innerWidth > 0 && outerWidth > 0) {
          var ratio = outerWidth / innerWidth
          for (var i = 0; i < steps.length; i++) {
            if (Math.abs(ratio / steps[i] - 1) < 0.02) { zoom = steps[i]; break }
          }
        }
        document.documentElement.style.setProperty('--zoom', zoom)
        // zoomed in: long words may hyphenate and break (main.scss)
        document.documentElement.classList.toggle('is-zoomed', zoom > 1)
      }
      update()
      addEventListener('resize', update)
    })();
  </script>
  <title><?= $page->isHomePage() ? $site->title()->or('Kunstverein Heilbronn')->esc() : $page->title()->esc() . ' | ' . $site->title()->or('Kunstverein Heilbronn')->esc() ?></title>
<?php snippet('seo') ?>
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
<a class="skip-link" href="#main"><?= t('ui.skip_to_content') ?></a>
