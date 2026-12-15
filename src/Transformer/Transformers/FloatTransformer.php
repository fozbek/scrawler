<?php

namespace Scrawler\Transformer\Transformers;

use Scrawler\Transformer\TransformerInterface;

final class FloatTransformer implements TransformerInterface
{
    public function transform($value)
    {
        if (is_scalar($value) || $value === null || is_array($value) || is_resource($value)) {
            return (float) $value;
        }

        return $value;
    }

    public function getName(): string
    {
        return 'float';
    }
}
