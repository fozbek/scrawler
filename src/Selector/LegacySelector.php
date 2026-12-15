<?php

namespace Scrawler\Selector;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Symfony\Component\CssSelector\CssSelectorConverter;
use Symfony\Component\CssSelector\XPath\Translator;
use Symfony\Component\DomCrawler\Crawler;

/** @internal Preserve the selector extensions accepted by Scrawler 2.0. */
final class LegacySelector
{
    public static function filter(Crawler $crawler, string $css): Crawler
    {
        $converter = new CssSelectorConverter();
        $predicates = [];
        // Leave quoted values alone. Translate only the legacy predicates and
        // let Symfony parse the surrounding CSS, including groups and combinators.
        $pattern = <<<'REGEX'
~(?:"(?:\\.|[^"\\])*"|'(?:\\.|[^'\\])*')(*SKIP)(*F)|:(?:(not-empty|empty|first-child|last-child)\b|(contains|has)\(([^()]*)\))~
REGEX;
        $selector = preg_replace_callback($pattern, static function (array $match) use (&$predicates, $converter) {
            $predicate = match ($match[1] ?: $match[2]) {
                'empty' => 'not(*)',
                'not-empty' => '*',
                'first-child' => 'position() = 1',
                'last-child' => 'position() = last()',
                'has' => $converter->toXPath(trim($match[3]), 'descendant::'),
                default => self::contains($match[3]),
            };

            // Use a unique attribute token so literal selector values stay untouched.
            $token = 'scrawler-'.bin2hex(random_bytes(8));
            $predicates['@'.$token] = '('.$predicate.')';

            return '['.$token.']';
        }, $css);

        if (!$predicates || $selector === null) {
            return $crawler->filter($css);
        }

        // XPath // evaluates position() within each parent. A descendant-or-self
        // axis would instead count matches across the entire subtree.
        if (str_contains($css, ":first-child") || str_contains($css, ":last-child")) {
            $node = $crawler->getNode(0);
            if (!$node instanceof DOMElement) {
                return new Crawler();
            }
            $document = new DOMDocument();
            $document->appendChild($document->importNode($node, true));
            $xpath = strtr($converter->toXPath($selector, "//"), $predicates);
            $matches = (new DOMXPath($document))->query($xpath);

            $result = new Crawler();
            foreach ($matches ?: [] as $match) {
                if ($match instanceof DOMElement) {
                    $result->addNode($match);
                }
            }

            return $result;
        }

        return $crawler->filterXPath(strtr($converter->toXPath($selector), $predicates));
    }

    private static function contains(string $arguments): string
    {
        $parts = array_map('trim', explode(',', $arguments));
        $needle = trim($parts[0], '"\'');
        $text = 'text()';
        if (($parts[1] ?? 'true') === 'false') {
            $upper = Translator::getXpathLiteral(mb_strtoupper($needle));
            $needle = mb_strtolower($needle);
            $lower = Translator::getXpathLiteral($needle);
            $text = "translate(., $upper, $lower)";
        }

        $literal = Translator::getXpathLiteral($needle);

        return ($parts[2] ?? 'false') === 'true' ? "$text = $literal" : "contains($text, $literal)";
    }
}
