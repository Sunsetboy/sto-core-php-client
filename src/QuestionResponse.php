<?php
declare(strict_types=1);

namespace StoCore;

class QuestionResponse
{
    public function __construct(
        public readonly int $id,
        public readonly int $siteId,
        public readonly string $externalId,
        public readonly string $authorName,
        public readonly string $text,
        public readonly int $price,
        public readonly string $currency,
        public readonly string $createdAt,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id:         (int) ($data['id'] ?? 0),
            siteId:     (int) ($data['site_id'] ?? 0),
            externalId: (string) ($data['external_id'] ?? ''),
            authorName: (string) ($data['author_name'] ?? ''),
            text:       (string) ($data['text'] ?? ''),
            price:      (int) ($data['price'] ?? 0),
            currency:   (string) ($data['currency'] ?? 'RUB'),
            createdAt:  (string) ($data['created_at'] ?? ''),
        );
    }
}
