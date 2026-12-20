<?php

/** @var array $deliveryNotes */

use App\Models\DeliveryNote;
use App\Models\Supplier;
use Framework\Facades\Format;

/** @var ?\App\Models\Invoice $invoice */

$docName = '';
if (isset($invoice)) {
    $docName = 'Auszahlung für Rechnung ' . $invoice->getYear() . ' ' . $invoice->getNr();
} else {
    $docName = 'Auszahlung für das Jahr ' . $deliveryNotes[0]->getYear();
}

$lastSupplier = null;
$GLOBALS['sumAmount'] = 0;
$GLOBALS['sumPayout'] = 0;

function printSum()
{ ?>
        <tr style="height:2px;"><td style="height:2px;" colspan="4"><hr></td></tr>
        <tr>
            <td></td>
            <td style="text-align: right;">Summe:</td>
            <td style="text-align: right;"><?= $GLOBALS['sumAmount'] ?></td>
            <td style="text-align: right;"><?= Format::currency($GLOBALS['sumPayout']) ?></td>
        </tr>
    </table><br><br>
<?php
}

function printSupplierHeader(Supplier $supplier)
{ ?>
    <table style="width: 100%;">
        <colgroup>
            <col width="25%">
            <col width="20%">
            <col width="15%">
            <col width="40%">
        </colgroup>
        <thead>
            <tr>
                <td colspan="4"><i><?= $supplier->getName() ?></i></td>
            </tr>
            <tr>
                <th style="text-align: center;"><strong>Lieferschein-Nr.</strong></th>
                <th style="text-align: center;"><strong>Lieferdatum</strong></th>
                <th style="text-align: center;"><strong>Menge in <?= setting('massUnit')?></strong></th>
                <th style="text-align: center;"><strong>x Preis in <?= setting('currencyUnit') ?></strong></th>
            </tr>
        </thead>
<?php
}

function printDeliveryNoteLine(DeliveryNote $deliveryNote)
{
    $price = $deliveryNote->getSupplier()->getHasFullPayout() ?
    $deliveryNote->getPrice()->getPrice() : $deliveryNote->getPrice()->getPricePayout();
    $GLOBALS['sumAmount'] += $deliveryNote->getAmount();
    $GLOBALS['sumPayout'] += $price * $deliveryNote->getAmount();
?>
    <tr>
        <td style="text-align: right;"><?= $deliveryNote->getNr() ?></td>
        <td style="text-align: center;"><?= Format::date($deliveryNote->getDeliveryDate()) ?></td>
        <td style="text-align: right;"><?= $deliveryNote->getAmount() ?></td>
        <td style="text-align: right;">x <?= $price ?> = <?= Format::currency($price * $deliveryNote->getAmount()) ?></td>
    </tr>
<?php
}
?>

<h1 style="text-align: center;"><?= $docName ?></h1><br>

<?php
    /** @var \App\Models\DeliveryNote $deliveryNote */
    foreach ($deliveryNotes as $deliveryNote) {
        if ($deliveryNote->getSupplier()->getHasNoPayout()) {
            continue;
        }

        if ($deliveryNote->getSupplier()->getId() !== $lastSupplier) {
            if ($lastSupplier !== null) {
                printSum();
            }

            $lastSupplier = $deliveryNote->getSupplier()->getId();
            $GLOBALS['sumAmount'] = 0;
            $GLOBALS['sumPayout'] = 0;

            printSupplierHeader($deliveryNote->getSupplier());
        }

        printDeliveryNoteLine($deliveryNote);
    }

    if ($lastSupplier !== null) {
        printSum();
    }
?>
