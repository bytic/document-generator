<?php

declare(strict_types=1);

namespace ByTIC\DocumentGenerator\Letters\Dto;

enum Orientation: string
{
    case Landscape = 'l';
    case Portrait = 'p';

    public static function normalize(self|string|null $orientation): self
    {
        if ($orientation instanceof self) {
            return $orientation;
        }

        return self::tryFrom(strtolower(trim($orientation ?? ''))) ?? self::Landscape;
    }

    public function pdfValue(): string
    {
        return strtoupper($this->value);
    }
}
