<?php

namespace Scrawler\Extractor;

/**
 * Fallback extractor that returns null for unhandled values.
 */
final class NullExtractor implements ExtractorInterface
{
    /** @return null */
    public function extract($context, $value)
    {
        return null;
    }

    public function canHandle($value): bool
    {
        return true;
    }
}
