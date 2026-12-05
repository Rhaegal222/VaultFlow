<?php
declare(strict_types=1);

namespace App\Data\Documents;

final readonly class OcrPage
{
    /** @param list<array{text:string,left:int,top:int,width:int,height:int,confidence:float}> $words */
    public function __construct(public string $text, public array $words, public ?int $imageWidth = null, public ?int $imageHeight = null) {}
}
