<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Conversion;

use Symfony\Component\Yaml\Yaml;

final class FrontMatterBuilder
{
    /**
     * @param array<string, mixed> $data
     */
    public function build(array $data): string
    {
        $data = array_filter($data, static fn (mixed $value): bool => null !== $value && '' !== $value && [] !== $value);

        if ([] === $data) {
            return '';
        }

        return "---\n" . Yaml::dump($data, 2, 2) . "---\n\n";
    }
}
