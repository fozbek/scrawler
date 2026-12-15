<?php

namespace Scrawler\Transformer\Transformers;

use Scrawler\Transformer\TransformerInterface;

final class IntTransformer implements TransformerInterface
{
    public function transform($value)
    {
        if (is_scalar($value) || $value === null || is_array($value) || is_resource($value)) {
            return (int) $value;
        }

        return $value;
    }

    public function getName(): string
    {
        return 'int';
    }
}
