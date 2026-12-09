<?php
// Events have no page of their own, they are listed on „Termine“ (and on the
// homepage). Their address leads to the linked exhibition or trip, else to
// the overview.
$target = $page->ausstellung()->toPages()->first()
    ?? $page->reise()->toPages()->first()
    ?? $page->parent();

go($target->url(), 301);
