<?php
declare(strict_types=1);

namespace App\Services\Documents;

use App\Data\Documents\OcrPage;

final class OcrEvidence
{
    /** Geometry and confidence only: do not duplicate unfiltered OCR text, which
     * could contain clinical information, tax IDs or other unnecessary data. */
    public static function summarize(OcrPage $page): array
    {
        $boxes = [];
        $sum = 0;
        $low = 0;
        foreach ($page->words as $word) {
            $confidence = (float) $word['confidence'];
            $sum += $confidence;
            $low += $confidence < 70 ? 1 : 0;
            $boxes[] = array_intersect_key($word, array_flip(['left', 'top', 'width', 'height', 'confidence']));
        }
        $count = count($boxes);
        return ['provider' => 'tesseract_local', 'coordinate_space' => 'image_pixels',
            'width' => $page->imageWidth, 'height' => $page->imageHeight,
            'word_count' => $count, 'mean_confidence' => $count ? round($sum / $count, 2) : null,
            'low_confidence_count' => $low, 'boxes' => $boxes];
    }
}
