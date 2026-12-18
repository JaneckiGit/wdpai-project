<?php
// Plakietki trybów lokalu z ceną za godzinę (pierwsze okno każdego trybu) – Odkrywaj i panel gospodarza.
// Widok dołącza ten plik w pętli, więc $price wczytujemy tylko raz.
$price ??= require __DIR__ . '/price.php';
$windows = $venue->getWindowsByMode();
?>
<?php if (isset($windows['seats'])): ?>
    <li class="badge badge--seats"><?= $t('offer.seats_price', ['price' => $price($windows['seats']->getPrice())]) ?></li>
<?php endif; ?>
<?php if (isset($windows['exclusive'])): ?>
    <li class="badge badge--exclusive"><?= $t('offer.exclusive_price', ['price' => $price($windows['exclusive']->getPrice())]) ?></li>
<?php endif; ?>
