<?php snippet('head') ?>
<div id="swup" class="transition-page">

<main id="main" class="page">
  <div class="page__inner">
    <p class="eyebrow"><?= $kirby->language()?->code() === 'en' ? 'Error' : 'Fehler' ?></p>
    <h1><?= $page->title()->esc() ?></h1>
    <?php if ($page->text()->isNotEmpty()): ?>
      <div class="copy">
        <?= $page->text()->kirbytext() ?>
      </div>
    <?php endif ?>
    <p><a href="<?= $site->url() ?>"><?= t('ui.homepage') ?></a></p>
  </div>
</main>
<?php snippet('page-end') ?>
