<?php

namespace Scrawler\Extractor;

/**
 * Extracts repeated elements as a list.
 *
 * Supports both old and new syntax formats.
 * Old: ['list-selector' => '...', 'content' => [...]]
 * New: ['.selector' => [...], 'limit' => 10, 'offset' => 0]
 */
final class ListExtractor implements ExtractorInterface
{
    private ExtractorFactory $factory;

    public function __construct(ExtractorFactory $factory)
    {
        $this->factory = $factory;
    }

    /**
     * @param mixed $value
     * @return array<int, array<int|string, mixed>>
     */
    public function extract($context, $value): array
    {
        $normalized = $this->normalizeSchema($value);
        if ($normalized === null) {
            return [];
        }

        $items = [];
        $elements = $context->find($normalized["selector"]);

        // Apply offset
        if ($normalized["offset"] > 0) {
            $elements = array_slice($elements, $normalized["offset"]);
        }

        // Apply limit
        if ($normalized["limit"] !== null) {
            $elements = array_slice($elements, 0, $normalized["limit"]);
        }

        foreach ($elements as $element) {
            if (!$element instanceof \DiDom\Element) {
                continue;
            }

            $item = [];
            foreach ($normalized["content"] as $key => $contentValue) {
                $extractor = $this->factory->create($contentValue);
                $item[$key] = $extractor->extract($element, $contentValue);
            }
            $items[] = $item;
        }

        return $items;
    }

    public function canHandle($value): bool
    {
        return $this->normalizeSchema($value) !== null;
    }

    /**
     * @return array{selector: string, content: array<array-key, mixed>, limit: int|null, offset: int}|null
     */
    private function normalizeSchema(mixed $value): ?array
    {
        if (!is_array($value)) {
            return null;
        }

        $limit = is_int($value["limit"] ?? null) ? $value["limit"] : null;
        $offset = is_int($value["offset"] ?? null) ? $value["offset"] : 0;

        if (isset($value["list-selector"])) {
            if (!is_string($value["list-selector"]) || !is_array($value["content"] ?? null)) {
                return null;
            }
            $selector = $value["list-selector"];
            $content = $value["content"];
        } else {
            $selector = null;
            $content = [];
            foreach ($value as $key => $val) {
                if (is_string($key) && $key !== "limit" && $key !== "offset" &&
                    is_array($val) && $this->isCssSelector($key)) {
                    $selector = $key;
                    $content = $val;
                }
            }
        }

        if ($selector === null) {
            return null;
        }

        return compact("selector", "content", "limit", "offset");
    }

    /**
     * Check if a string looks like a CSS selector.
     */
    private function isCssSelector(string $str): bool
    {
        // Simple heuristic: starts with . # [ or contains common CSS selector chars
        return str_starts_with($str, ".") ||
                str_starts_with($str, "#") ||
                str_starts_with($str, "[") ||
                preg_match('/^[a-z][a-z0-9]*$/i', $str) || // tag name
                str_contains($str, " ") || // descendant selector
                str_contains($str, ">") || // child selector
                str_contains($str, "@"); // attribute selector
    }
}
