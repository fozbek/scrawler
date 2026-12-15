<?php

namespace Scrawler\Extractor;

use DOMDocument;
use DOMElement;
use InvalidArgumentException;
use Scrawler\Selector\LegacySelector;
use Symfony\Component\DomCrawler\Crawler;

/** @internal Distinguishes the document from the current list item. */
final class Context
{
    private function __construct(
        private Crawler $crawler,
        private bool $isItem,
    ) {
    }

    public static function fromHtml(string $html): self
    {
        // Keep libxml's fragment handling (notably standalone tr and td nodes).
        $document = new DOMDocument('1.0', 'UTF-8');
        $document->preserveWhiteSpace = false;
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML('<?xml encoding="UTF-8">'.trim($html), LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        return new self(new Crawler($document), false);
    }

    public static function from(mixed $context): self
    {
        if ($context instanceof self) {
            return $context;
        }

        if ($context instanceof Crawler) {
            return new self($context, true);
        }

        // Older callers can still supply their own DiDOM objects without a hard dependency.
        if (is_object($context) && is_callable([$context, 'getDocument'])) {
            $context = $context->getDocument();
        } elseif (is_object($context) && is_callable([$context, 'getNode'])) {
            $context = $context->getNode();
        }

        if ($context instanceof DOMDocument || $context instanceof DOMElement) {
            return new self(new Crawler($context), $context instanceof DOMElement);
        }

        throw new InvalidArgumentException('Expected a document or element.');
    }

    public function currentText(): ?string
    {
        return $this->isItem && $this->crawler->count() ? trim($this->crawler->text(null, false)) : null;
    }

    public function currentAttribute(string $attribute): ?string
    {
        if (!$this->isItem) {
            throw new InvalidArgumentException('The expression must not be empty.');
        }

        return $this->crawler->count() ? $this->crawler->attr($attribute) : null;
    }

    public function select(string $css): Crawler
    {
        if (trim($css) === '') {
            throw new InvalidArgumentException('The expression must not be empty.');
        }

        return str_contains($css, ':')
            ? LegacySelector::filter($this->crawler, $css)
            : $this->crawler->filter($css);
    }

    /** @return list<self> */
    public function find(string $css): array
    {
        $items = [];
        foreach ($this->select($css) as $node) {
            if ($node instanceof DOMElement) {
                $items[] = new self(new Crawler($node), true);
            }
        }

        return $items;
    }
}
