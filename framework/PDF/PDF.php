<?php

declare(strict_types = 1);

namespace Framework\PDF;

use Com\Tecnick\Pdf\Page\Unit;
use Com\Tecnick\Pdf\PdfConformance;
use Com\Tecnick\Pdf\Tcpdf;
use Framework\Facades\Path;

class PDF
{
    private ?Tcpdf $pdf = null;

    public function createPDF(string $author, string $title, string $subject, string $html): self
    {
        require_once Path::join(__DIR__, '..', '..', 'vendor', 'autoload.php');

        if (!defined('K_PATH_FONTS')) {
            define(
                'K_PATH_FONTS',
                realpath(Path::join(__DIR__, '..', '..', 'vendor', 'tecnickcom', 'tc-lib-pdf-font', 'target', 'fonts'))
            );
        }

        $this->pdf = new Tcpdf(
            unit: Unit::Millimeter,
            isunicode: true,
            subsetfont: false,
            compress: true,
            mode: PdfConformance::None,
        );

        // Document information
        $this->pdf->setCreator('Bio-Manager');
        $this->pdf->setAuthor($author);
        $this->pdf->setTitle($title);
        $this->pdf->setSubject($subject);
        $this->pdf->setPDFFilename($title . '.pdf');

        // Configure layout
        $font = $this->pdf->font->insert($this->pdf->pon, 'dejavusans', '', 10);

        // Add content
        $this->pdf->addPage(['margin' => ['PL' => 15, 'PR' => 15, 'CT' => 15, 'CB' => 15]]);
        $this->pdf->page->addContent($font['out']);
        $this->pdf->addHTMLCell(
            html: $html,
            posx: 15,
            posy: 15,
            width: 180,
        );

        return $this;
    }

    /** Show the created PDF in the browser */
    public function showInBrowser(string $fileName): void
    {
        if ($this->pdf === null) {
            throw new \LogicException('The PDF must be created before it can be shown.');
        }

        $this->pdf->setPDFFilename($fileName . '.pdf');
        $this->pdf->renderPDF($this->pdf->getOutPDFString());
    }
}