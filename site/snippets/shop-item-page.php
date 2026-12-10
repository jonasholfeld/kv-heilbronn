<?php snippet('head') ?>
<?php snippet('navi', ['includeSiteMenu' => false]) ?>
<?php
// Editions and catalogues have order forms of their own (kv-forms plugin)
$form       = $page->intendedTemplate()->name() === 'katalog' ? 'katalog' : 'edition';
$soldOut    = $page->vergriffen()->toBool();
$formResult = $soldOut ? null : $page->formResult($form);
$orderLabel = kvFormConfig($form)?->formularOeffnen()->or(t('ui.order'))->value() ?? t('ui.order');

// The exhibition that links this edition/catalogue (its fields „Zugehöriger
// Katalog“ / „Zugehörige Edition“); with several the latest one
$exhibition = page('ausstellungen')?->children()->listed()
    ->filter(fn ($item) => $item->{$form}()->toPage()?->is($page) === true)
    ->sortBy('startdatum', 'desc')
    ->first();
?>

<main id="main" class="shop-item-page shop-item-page--<?= $form ?><?= $formResult ? ' is-form-open' : '' ?>" data-form-host style="--color: <?= $page->color()->or('#000000') ?>">
  <h1 class="visually-hidden"><?= $page->isHomePage() ? $site->title()->or('Kunstverein Heilbronn')->esc() : $page->title()->esc() ?></h1>
    <aside class="shop-sidebar sidebar-small">
        <div class="shop-page-info page-info"><a data-back-link href="<?= page('shop')->url() ?>"><?= t('ui.shop') ?></a></div>
        <button class="menu-button-js bubble bubble-inverted" type="button"><?= t('ui.menu') ?></button>
        <a class="shop-pill shop-pill--dark shop-home-link home-link bubble" href="<?= site()->url() ?>"><?= t('ui.homepage') ?></a>
    </aside>
    <div class="shop-item-page__right">
        <div class="shop-item-page__text">
            <h2>
                <?php if($page->kuenstler()->isNotEmpty()): ?>
                    <span><?= $page->kuenstler()->html() ?></span>
                <?php endif ?>
                <span><?= $page->title()->html() ?></span>
            </h2>
            <div class="shop-item-page__description">
                <?= $page->beschreibung()->kt() ?>
            </div>
            <div class="shop-item-page__order">
                <?php if (!$soldOut): ?>
                <button class="bestellen-btn" type="button" data-form-open><?= esc($orderLabel) ?></button>
                <?php endif ?>
                <?php if ($exhibition): ?>
                    <?php // Mobile only: the button bar below is hidden there ?>
                    <a class="shop-item-page__exhibition-link shop-item-page__exhibition-link--mobile" href="<?= $exhibition->url() ?>"><?= t('ui.exhibition') ?></a>
                <?php endif ?>
            </div>
        </div>
        <div class="shop-item-buttons-wrapper">
            <a class="schließen-btn" data-back-link href="<?= page('shop')->url() ?>"><?= t('ui.shop') ?></a>
            <?php if ($exhibition): ?>
                <a class="shop-item-page__exhibition-link" href="<?= $exhibition->url() ?>"><?= t('ui.exhibition') ?></a>
            <?php endif ?>
        </div>
    </div>
    <div class="shop-item-page__left">
        <button class="shop-item-page__zoom-close" type="button" data-zoom-close><?= t('ui.close') ?></button>
        <div class="scroll-container">
            <?php $galerie = $page->galerie()->toFiles() ?>
            <?php foreach($galerie as $img): ?>
                <div class="shop-item-page__image-container" data-zoom-toggle>
                    <?php if($img): ?>
                        <?php snippet('image', [
                            'file'     => $img,
                            'alt'      => $img->alt()->or($page->kuenstler())->value(),
                            'sizes'    => '44vw',
                            'priority' => $img->isFirst($galerie),
                        ]) ?>
                        <div class="shop-item-page__image-caption-wrapper">
                            <?php if($img->credit()->isNotEmpty()): ?>
                                <div class="shop-item-page__image-credit"><?= nl2br($img->credit()->html()) ?></div>
                            <?php endif ?>
                        </div>
                    <?php endif ?>
                </div>
            <?php endforeach ?>
        </div>
    </div>
    <?php if (!$soldOut): ?>
    <?php snippet('form-overlay', ['form' => $form, 'result' => $formResult]) ?>
    <?php endif ?>
</main>
<?php snippet('page-end') ?>
