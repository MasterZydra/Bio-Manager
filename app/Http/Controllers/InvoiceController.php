<?php

declare(strict_types = 1);

namespace App\Http\Controllers;

use App\Models\DeliveryNote;
use App\Models\Invoice;
use Framework\Authentication\Auth;
use Framework\Facades\Http;
use Framework\Message\Message;
use Framework\Message\Type;

class InvoiceController extends \Framework\Routing\BaseController implements \Framework\Routing\ModelControllerInterface
{
    /**
     * Show list of all models
     * Route: <base route>
     */
    public function index(): void
    {
        Auth::checkRole('Maintainer');

        view('entities.invoice.index', ['invoices' => Invoice::all()]);
    }

    /**
     * Show the details of one model
     * Route: <base route>/show
     */
    public function show(): void
    {
        Auth::checkRole('Maintainer');

        $invoice = Invoice::findById(Http::param('id'));

        $deliveryNotesWithoutPrice = $invoice->getDeliveryNotesWithoutPrice();
        /** @var \App\Models\DeliveryNote $deliveryNote */
        foreach ($deliveryNotesWithoutPrice as $deliveryNote) {
            Message::setMessage(__('MissingPriceForInvoice',
                htmlspecialchars($deliveryNote->getProduct()->getName(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                $deliveryNote->getYear(),
                htmlspecialchars($deliveryNote->getRecipient()->getName(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            ), Type::Error);
        }
        if ($deliveryNotesWithoutPrice !== []) {
            Http::redirect('invoice');
        }

        new \Framework\PDF\PDF()
            ->createPDF(setting('invoiceAuthor'), $invoice->PdfInvoiceName(), $invoice->PdfInvoiceName(), render('pdf.invoice', ['invoice' => $invoice]))
            ->showInBrowser($invoice->PdfInvoiceName());
    }

    /**
     * Show form to create one model
     * Route: <base route>/create
     */
    public function create(): void
    {
        Auth::checkRole('Maintainer');

        view('entities.invoice.create');
    }

    /**
     * Create a new model with the informations from the create form
     * Route: <base route>/store
     */
    public function store(): void
    {
        Auth::checkRole('Maintainer');

        $year = intval(Http::param('year'));
        $nr = Invoice::nextInvoiceNr($year);

        new Invoice()
            ->setYear($year)
            ->setNr($nr)
            ->setInvoiceDate(date('Y-m-d'))
            ->setFromHttpParam('recipientId')
            ->setIsPaid(false)
            ->save();
        
        $invoice = Invoice::findByYearAndNr($year, $nr);

        Http::redirect('invoice/edit?id=' . $invoice->getId());
    }

    /**
     * Show form to edit one model
     * Route: <base route>/edit
     */
    public function edit(): void
    {
        Auth::checkRole('Maintainer');

        view('entities.invoice.edit', ['invoice' => Invoice::findById(Http::param('id'))]);
    }

    /**
     * Update one model with the informations from the edit form
     * Route: <base route>/update
     */
    public function update(): void
    {
        Auth::checkRole('Maintainer');

        $invoice = Invoice::findById(Http::param('id'))
            ->setFromHttpParams(['invoiceDate', 'recipientId', 'isPaid'])
            ->save();

        foreach (Http::param('deliveryNote') as $deliveryNoteId) {
            $parts = explode('-', $deliveryNoteId);
            $deliveryNote = DeliveryNote::findById(intval($parts[0]));

            // Check if delivery note requires an update
            if ($deliveryNote->getInvoiceId() === $invoice->getId()) {
                continue;
            }

            $deliveryNote
                ->setInvoiceId($parts[1] === "1" ? $invoice->getId(): null)
                ->save();
        }

        Http::redirect('invoice');
    }

    /**
     * Delete one model
     * Route: <base route>/destroy
     */
    public function destroy(): void
    {
        Auth::checkRole('Maintainer');

        Invoice::delete(Http::param('id'));

        Http::redirect('invoice');
    }
}
