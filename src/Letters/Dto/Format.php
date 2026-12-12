<?php

declare(strict_types=1);

namespace ByTIC\DocumentGenerator\Letters\Dto;

enum Format: string
{
    case A4 = 'A4';
    case A3 = 'A3';

    public static function normalize(self|string|null $format): self
    {
        if ($format instanceof self) {
            return $format;
        }

        return self::tryFrom(strtoupper(trim($format ?? ''))) ?? self::A4;
    }

    public function pdfValue(): string
    {
        return $this->value;
    }
}
