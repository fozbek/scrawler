<?php

namespace Scrawler\Transformer\Transformers;

use Scrawler\Transformer\TransformerInterface;

final class StringTransformer implements TransformerInterface
{
    public function transform($value)
    {
        if (is_scalar($value) || $value === null || $value instanceof \Stringable || is_resource($value)) {
            return (string) $value;
        }

        return $value;
    }

    public function getName(): string
    {
        return 'string';
    }
}
