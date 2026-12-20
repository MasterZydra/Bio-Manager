<?php

use Framework\Facades\Convert;
use Framework\Facades\Format;

?>
<?= component('layout.header') ?>

<h1><?= __('Invoice') ?></h1>

<p>
    <a href="invoice/create"><?= __('AddInvoice') ?></a>
</p>

<?= component('filterInput') ?>

<table id="dataTable" class="scrollable">
    <tr>
        <th class="center"><?= __('Year') ?></th>
        <th class="center"><?= __('No.') ?></th>
        <th class="center"><?= __('Date') ?></th>
        <th class="center"><?= __('Recipient') ?></th>
        <th class="center"><?= __('IsPaid') ?></th>
        <th class="center"><?= __('Actions') ?></th>
    </tr>
    <?php /** @var \App\Models\Invoice $invoice */
    foreach ($invoices as $invoice): ?>
    <tr>
        <td class="center"><?= $invoice->getYear() ?></td>
        <td class="center"><?= $invoice->getNr() ?></td>
        <td class="center"><?= Format::date($invoice->getInvoiceDate()) ?></td>
        <td><?= $invoice->getRecipient()->getName() ?></td>
        <td class="center"><?= Convert::boolToTString($invoice->getIsPaid()) ?></td>
        <td class="actions"><a href="invoice/edit?id=<?= $invoice->getId() ?>" aria-label="<?= __('Edit') ?>" title="<?= __('Edit') ?>"><i class="fa-solid fa-pen" aria-hidden="true"></i></a> <a href="invoice/show?id=<?= $invoice->getId() ?>" aria-label="PDF" title="PDF" target="_blank"><i class="fa-solid fa-file-pdf" aria-hidden="true"></i></a></td>
    </tr>
    <?php endforeach ?>
</table>

<?= component('layout.footer') ?>