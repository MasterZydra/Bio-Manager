<?php

use Framework\Facades\Format;

?>
<?= component('layout.header') ?>

<h1><?= __('DeliveryNote') ?></h1>

<p>
    <a href="deliveryNote/create"><?= __('AddDeliveryNote') ?></a>
</p>

<?= component('filterInput') ?>
<table id="dataTable" class="scrollable">
    <tr>
        <th class="center"><?= __('Year') ?></th>
        <th class="center"><?= __('No.') ?></th>
        <th class="center"><?= __('Date') ?></th>
        <th class="center"><?= __('Amount') ?> (<?= __('inX', setting('massUnit')) ?>)</th>
        <th class="center"><?= __('Supplier') ?></th>
        <th class="center"><?= __('Product') ?></th>
        <th class="center"><?= __('Recipient') ?></th>
        <th class="center"><?= __('Actions') ?></th>
    </tr>
    <?php /** @var \App\Models\DeliveryNote $deliveryNote */
    foreach ($deliveryNotes as $deliveryNote): ?>
    <tr>
        <td class="center"><?= $deliveryNote->getYear() ?></td>
        <td class="center"><?= $deliveryNote->getNr() ?></td>
        <td class="center"><?= Format::date($deliveryNote->getDeliveryDate()) ?></td>
        <td class="right"><?= $deliveryNote->getAmount() ?></td>
        <td><?= $deliveryNote->getSupplier()->getName() ?></td>
        <td><?= $deliveryNote->getProduct()->getName() ?></td>
        <td><?= $deliveryNote->getRecipient()->getName() ?></td>
        <td class="actions">
            <a href="deliveryNote/edit?id=<?= $deliveryNote->getId() ?>" aria-label="<?= __('Edit') ?>" title="<?= __('Edit') ?>"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
            <a href="volumeDistribution/edit?id=<?= $deliveryNote->getId() ?>" aria-label="<?= __('VolumeDistribution') ?>" title="<?= __('VolumeDistribution') ?>"><i class="fa-solid fa-object-ungroup" aria-hidden="true"></i></a>
        </td>
    </tr>
    <?php endforeach ?>
</table>

<?= component('layout.footer') ?>