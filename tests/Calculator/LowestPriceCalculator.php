<?php

declare(strict_types=1);

namespace Setono\SyliusToggleVatPlugin\Tests\Calculator;

use Sylius\Component\Core\Calculator\ProductVariantPricesCalculatorInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;

/**
 * A calculator that also gives the lowest price before a discount, like the one of Sylius 1.13 and up
 *
 * @psalm-suppress DeprecatedInterface
 */
final class LowestPriceCalculator implements ProductVariantPricesCalculatorInterface
{
    public function __construct(private readonly ?int $lowestPrice)
    {
    }

    public function calculate(ProductVariantInterface $productVariant, array $context): int
    {
        return 800;
    }

    public function calculateOriginal(ProductVariantInterface $productVariant, array $context): int
    {
        return 1100;
    }

    public function calculateLowestPriceBeforeDiscount(ProductVariantInterface $productVariant, array $context): ?int
    {
        return $this->lowestPrice;
    }
}
