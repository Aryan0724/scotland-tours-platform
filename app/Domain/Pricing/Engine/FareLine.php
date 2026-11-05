<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Engine;

/** One line of the fare breakdown shown to customers and stored on the booking. */
final readonly class FareLine
{
    public function __construct(
        public FareLineType $type,
        public string $label,
        public Money $amount,
        public ?string $reference = null,
    ) {
    }

    /** @return array{type: string, label: string, amount_pence: int, reference: ?string} */
    public function toArray(): array
    {
        return [
            'type' => $this->type->value,
            'label' => $this->label,
            'amount_pence' => $this->amount->pence,
            'reference' => $this->reference,
        ];
    }
}
