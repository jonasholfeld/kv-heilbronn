<?php snippet('head') ?>
<?php snippet('navi', ['includeSiteMenu' => false]) ?>

<main id="main" class="page">
  <div class="page__inner">
    <h1><?= $page->title()->esc() ?></h1>
    <?php if ($page->text()->isNotEmpty()): ?>
      <div class="copy">
        <?= $page->text()->kirbytext() ?>
      </div>
    <?php endif ?>
  </div>
</main>
<?php snippet('foot') ?>
