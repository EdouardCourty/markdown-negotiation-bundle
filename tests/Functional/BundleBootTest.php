<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Tests\Functional;

use Ecourty\MarkdownNegotiationBundle\MarkdownNegotiationBundle;
use Ecourty\MarkdownNegotiationBundle\Tests\App\TestKernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class BundleBootTest extends KernelTestCase
{
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        restore_exception_handler();
    }

    public function testKernelBootsWithBundleRegistered(): void
    {
        $kernel = self::bootKernel();

        self::assertArrayHasKey('MarkdownNegotiationBundle', $kernel->getBundles());
        self::assertInstanceOf(MarkdownNegotiationBundle::class, $kernel->getBundle('MarkdownNegotiationBundle'));
    }
}
