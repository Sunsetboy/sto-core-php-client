<?php
declare(strict_types=1);

namespace StoCore;

class UpdateQuestionRequest
{
    public function __construct(
        public readonly string $text,
        public readonly string $authorName = '',
        public readonly int $price = 0,
        public readonly string $currency = 'RUB',
    ) {
    }

    public function toArray(): array
    {
        return [
            'text'        => $this->text,
            'author_name' => $this->authorName,
            'price'       => $this->price,
            'currency'    => $this->currency,
        ];
    }
}
