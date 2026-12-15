<?php

namespace Scrawler\Extractor;

/**
 * Interface for all extractors.
 */
interface ExtractorInterface
{
    /**
     * Extract data from the given context.
     *
     * @param object $context A Scrawler context, Symfony crawler or legacy DiDOM node
     * @param mixed $value The schema value that defines the extraction
     * @return mixed The extracted data
     */
    public function extract($context, $value);

    /**
     * Check if this extractor can handle the given value.
     *
     * @param mixed $value The schema value to check
     * @return bool True if this extractor can handle the value
     */
    public function canHandle($value): bool;
}
