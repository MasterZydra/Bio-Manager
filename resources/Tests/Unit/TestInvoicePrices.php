<?php

declare(strict_types = 1);

use App\Models\DeliveryNote;
use App\Models\Invoice;
use App\Models\Price;

return new class extends \Framework\Test\TestCase
{
    public function testMissingPrices(): void
    {
        $missing = $this->deliveryNoteWithPrice(new Price());
        $zeroPrice = $this->deliveryNoteWithPrice(new Price(['id' => 1, 'price' => 0]));
        $otherMissing = $this->deliveryNoteWithPrice(new Price());
        $invoice = new class([$zeroPrice, $missing, $otherMissing]) extends Invoice {
            public function __construct(private array $deliveryNotes) {}

            public function getDeliveryNotes(): array
            {
                return $this->deliveryNotes;
            }
        };

        $result = $invoice->getDeliveryNotesWithoutPrice();
        $this->assertEquals(2, count($result));
        $this->assertTrue($result[0] === $missing);
        $this->assertTrue($result[1] === $otherMissing);
    }

    public function testNoMissingPrices(): void
    {
        $priced = $this->deliveryNoteWithPrice(new Price(['id' => 2, 'price' => 12.5]));
        $zeroPrice = $this->deliveryNoteWithPrice(new Price(['id' => 3, 'price' => 0]));
        $invoice = new class([$priced, $zeroPrice]) extends Invoice {
            public function __construct(private array $deliveryNotes) {}

            public function getDeliveryNotes(): array
            {
                return $this->deliveryNotes;
            }
        };

        $this->assertEquals([], $invoice->getDeliveryNotesWithoutPrice());
    }

    public function testNoDeliveryNotes(): void
    {
        $invoice = new class extends Invoice {
            public function getDeliveryNotes(): array
            {
                return [];
            }
        };

        $this->assertEquals([], $invoice->getDeliveryNotesWithoutPrice());
    }

    private function deliveryNoteWithPrice(Price $price): DeliveryNote
    {
        return new class($price) extends DeliveryNote {
            public function __construct(private Price $price) {}

            public function getPrice(): Price
            {
                return $this->price;
            }
        };
    }
};
