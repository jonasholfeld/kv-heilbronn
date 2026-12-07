<?php
$category = t('ui.exhibitions');
$previewHeading = match ($exhiClass) {
    'archive' => t('ui.from_archives'),
    'current' => t('ui.current_exhibition'),
    default   => t('ui.exhibition_preview'),
};
$noImage = $exhibition->hideHomepageImages()->toBool();
?>

<div data-category="<?= $category ?>" data-category-url="<?= page('ausstellungen')?->url() ?>" class="exhibition-wrapper exhibition-wrapper--<?= $exhiClass ?><?= $noImage ? ' exhibition-wrapper--no-image' : '' ?> home-item" style="--color: <?= $exhibition->color()->esc() ?>;">
    <div class="inner-home-item">
    <a href="<?= $exhibition->url() ?>" class="exhibition-info exhibition-info--<?= $exhiClass ?>">
        <p class="exhibition__label exhibition__label--<?= $exhiClass ?>"><?= $previewHeading ?></p>
        <div class="exhibition__details exhibition__details--<?= $exhiClass ?>">
            <div class="exhibition__names exhibition__names--<?= $exhiClass ?>">
                <p><?= $exhibition->kuenstler()->esc() ?></p>
                <p><?= $exhibition->title()->esc() ?></p>
            </div>
            <div class="exhibition__dates exhibition__dates--<?= $exhiClass ?>">
                <p>
                    <?= $exhibition->startdatum()->toDate('d.m.Y') ?>
                    &ndash;
                    <?= $exhibition->enddatum()->toDate('d.m.Y') ?>
                </p>
                <?php if ($exhibition->eroffnungsdatum()->isNotEmpty()): ?>
                    <?php
                    $ts = $exhibition->eroffnungsdatum()->toDate();
                    $days   = ['So.', 'Mo.', 'Di.', 'Mi.', 'Do.', 'Fr.', 'Sa.'];
                    $months = ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];
                    ?>
                    <p>Eröffnung: <?= $days[date('w', $ts)] ?>, <?= date('j', $ts) ?>. <?= $months[date('n', $ts) - 1] ?>, <?= date('H', $ts) ?> Uhr</p>
                <?php endif ?>
            </div>
            <span class="exhibition__link exhibition__link--<?= $exhiClass ?>"><?= t('ui.more_information') ?></span>
        </div>
    </a>

    <div class="label-wrapper exhibition-wrapper__label-wrapper exhibition-wrapper__label-wrapper--<?= $exhiClass ?>">
        <span class="section-label category-label"><a href="<?= page('ausstellungen')->url() ?>"><?= $category ?></a></span>
        <span class="section-label"><a href="<?= page('ausstellungen')->url() ?>"><?= $exhiLabel ?></a></span>
    </div>
    
    <?php
    $selectedHomepageImages = $exhibition->homepageImages()->toFiles()->limit(3);
    $images = $selectedHomepageImages->isNotEmpty()
        ? $selectedHomepageImages
        : $exhibition->galerie()->toFiles()->limit(3);
    if ($noImage) {
        $images = $images->limit(0);
    }
    $imageCount = max(1, min(3, $images->count()));
    $singleOrientationClass = '';
    if ($images->count() === 1) {
        $singleImage = $images->first();
        if ($singleImage && ($singleImage->isPortrait() || $singleImage->isSquare())) {
            $singleOrientationClass = ' exhibition-gallery--single-portrait';
        } elseif ($singleImage && $singleImage->isLandscape()) {
            $singleOrientationClass = ' exhibition-gallery--single-landscape';
        }
    }
    $gallerySizes = match (true) {
        $imageCount === 3 => '33vw',
        $imageCount === 2 => '37vw',
        $singleOrientationClass === ' exhibition-gallery--single-portrait' => '50vw',
        default => '100vw',
    };
    ?>
    <?php if ($images->count() > 0): ?>
        <a href="<?= $exhibition->url() ?>" class="exhibition-gallery exhibition-gallery--count-<?= $imageCount ?><?= $singleOrientationClass ?>">
            <?php foreach ($images as $image): ?>
                <div class="exhibition-gallery__item">
                    <?php snippet('image', [
                        'file'     => $image,
                        'alt'      => $image->alt()->or($exhibition->kuenstler())->value(),
                        'sizes'    => $gallerySizes,
                        'priority' => $exhiClass === 'current',
                    ]) ?>
                </div>
            <?php endforeach ?>
        </a>
    <?php endif ?>
    </div>
</div>
