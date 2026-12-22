<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Tests\Unit\Conversion;

use Ecourty\MarkdownNegotiationBundle\Conversion\FrontMatterBuilder;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

final class FrontMatterBuilderTest extends TestCase
{
    public function testEmptyDataProducesNothing(): void
    {
        self::assertSame('', (new FrontMatterBuilder())->build([]));
        self::assertSame('', (new FrontMatterBuilder())->build(['a' => null, 'b' => '', 'c' => []]));
    }

    public function testValuesAreSafelyQuoted(): void
    {
        $data = ['title' => "Colon: here # and 'quotes'", 'list' => ['a', 'b'], 'multi' => "x\ny"];
        $front = (new FrontMatterBuilder())->build($data);

        self::assertStringStartsWith("---\n", $front);
        self::assertStringEndsWith("---\n\n", $front);
        self::assertSame($data, Yaml::parse(mb_substr($front, 4, -5)));
    }
}
