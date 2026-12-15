<?php

namespace Scrawler\Extractor;

use Scrawler\Selector\Selector;
use Scrawler\Transformer\TransformerRegistry;

/**
 * Extracts text content or attributes from elements.
 *
 * Supports transformers for value manipulation.
 */
final class TextExtractor implements ExtractorInterface
{
    private TransformerRegistry $transformerRegistry;

    public function __construct(
        ?TransformerRegistry $transformerRegistry = null,
    ) {
        $this->transformerRegistry =
            $transformerRegistry ?? new TransformerRegistry();
    }

    /**
     * @param mixed $value
     * @return mixed
     */
    public function extract($context, $value)
    {
        // Handle array format: [selector, transformers]
        if (is_array($value) && array_key_exists(0, $value)) {
            $selector = $value[0];
            $transformers = $value[1] ?? null;

            if (!is_string($selector)) {
                return null;
            }

            $result = $this->extractFromSelector($context, $selector);

            if ($transformers && is_string($transformers)) {
                $result = $this->transformerRegistry->applyChain(
                    $result,
                    $transformers,
                );
            }

            return $result;
        }

        // Handle simple string format
        if (is_string($value)) {
            return $this->extractFromSelector($context, $value);
        }

        return null;
    }

    public function canHandle($value): bool
    {
        // Handle string selectors
        if (is_string($value)) {
            return true;
        }

        // Handle array format: [selector, transformers]
        if (
            is_array($value) &&
            array_key_exists(0, $value) &&
            is_string($value[0])
        ) {
            return true;
        }

        return false;
    }

    private function extractFromSelector(object $context, string $selectorString): ?string
    {
        $selector = Selector::fromString($selectorString);
        $scope = Context::from($context);
        $css = $selector->getCssSelector();
        $attribute = $selector->getAttribute();

        if ($css === "" && $attribute !== null) {
            return $scope->currentAttribute($attribute);
        }

        $first = $scope->select($css)->first();
        if (!$first->count()) {
            return null;
        }

        return $attribute === null ? trim($first->text(null, false)) : $first->attr($attribute);
    }
}
