<?php

declare(strict_types=1);

namespace Setono\SyliusToggleVatPlugin\Tests\Calculator;

use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;
use Prophecy\Prophecy\ObjectProphecy;
use Setono\SyliusToggleVatPlugin\Calculator\ProductVariantPricesCalculator;
use Setono\SyliusToggleVatPlugin\Context\VatContextInterface;
use Sylius\Component\Addressing\Model\ZoneInterface;
use Sylius\Component\Core\Calculator\ProductVariantPricesCalculatorInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Component\Core\Model\TaxRateInterface;
use Sylius\Component\Taxation\Calculator\CalculatorInterface;
use Sylius\Component\Taxation\Resolver\TaxRateResolverInterface;

final class ProductVariantPricesCalculatorTest extends TestCase
{
    use ProphecyTrait;

    /** @var ObjectProphecy<ProductVariantPricesCalculatorInterface> */
    private ObjectProphecy $decoratedCalculator;

    /** @var ObjectProphecy<TaxRateResolverInterface> */
    private ObjectProphecy $taxRateResolver;

    /** @var ObjectProphecy<CalculatorInterface> */
    private ObjectProphecy $taxCalculator;

    /** @var ObjectProphecy<VatContextInterface> */
    private ObjectProphecy $vatContext;

    private ProductVariantPricesCalculator $calculator;

    protected function setUp(): void
    {
        $this->decoratedCalculator = $this->prophesize(ProductVariantPricesCalculatorInterface::class);
        $this->taxRateResolver = $this->prophesize(TaxRateResolverInterface::class);
        $this->taxCalculator = $this->prophesize(CalculatorInterface::class);
        $this->vatContext = $this->prophesize(VatContextInterface::class);

        $this->calculator = new ProductVariantPricesCalculator(
            $this->decoratedCalculator->reveal(),
            $this->taxRateResolver->reveal(),
            $this->taxCalculator->reveal(),
            $this->vatContext->reveal(),
        );
    }

    /** @test */
    public function it_returns_decorated_price_when_no_tax_zone_is_defined(): void
    {
        $productVariant = $this->prophesize(ProductVariantInterface::class)->reveal();
        $channel = $this->prophesize(ChannelInterface::class);
        $channel->getDefaultTaxZone()->willReturn(null);

        $context = ['channel' => $channel->reveal(), 'vat_context_aware' => true];
        $expectedPrice = 1000;

        $this->decoratedCalculator->calculate($productVariant, $context)->willReturn($expectedPrice);

        $result = $this->calculator->calculate($productVariant, $context);

        $this->assertSame($expectedPrice, $result);
    }

    /** @test */
    public function it_returns_decorated_price_when_no_tax_rate_is_resolved(): void
    {
        $productVariant = $this->prophesize(ProductVariantInterface::class)->reveal();
        $zone = $this->prophesize(ZoneInterface::class)->reveal();
        $channel = $this->prophesize(ChannelInterface::class);
        $channel->getDefaultTaxZone()->willReturn($zone);

        $context = ['channel' => $channel->reveal(), 'vat_context_aware' => true];
        $expectedPrice = 1000;

        $this->decoratedCalculator->calculate($productVariant, $context)->willReturn($expectedPrice);
        $this->taxRateResolver->resolve($productVariant, ['zone' => $zone])->willReturn(null);

        $result = $this->calculator->calculate($productVariant, $context);

        $this->assertSame($expectedPrice, $result);
    }

    /** @test */
    public function it_adds_tax_when_displaying_with_vat_and_tax_not_included_in_price(): void
    {
        $productVariant = $this->prophesize(ProductVariantInterface::class)->reveal();
        $zone = $this->prophesize(ZoneInterface::class)->reveal();
        $taxRate = $this->prophesize(TaxRateInterface::class);
        $taxRate->isIncludedInPrice()->willReturn(false);

        $channel = $this->prophesize(ChannelInterface::class);
        $channel->getDefaultTaxZone()->willReturn($zone);

        $context = ['channel' => $channel->reveal(), 'vat_context_aware' => true];
        $basePrice = 1000;
        $taxAmount = 230;
        $expectedPrice = $basePrice + $taxAmount;

        $this->decoratedCalculator->calculate($productVariant, $context)->willReturn($basePrice);
        $this->taxRateResolver->resolve($productVariant, ['zone' => $zone])->willReturn($taxRate->reveal());
        $this->taxCalculator->calculate($basePrice, $taxRate->reveal())->willReturn($taxAmount);
        $this->vatContext->displayWithVat()->willReturn(true);

        $result = $this->calculator->calculate($productVariant, $context);

        $this->assertSame($expectedPrice, $result);
    }

    /** @test */
    public function it_subtracts_tax_when_not_displaying_with_vat_and_tax_included_in_price(): void
    {
        $productVariant = $this->prophesize(ProductVariantInterface::class)->reveal();
        $zone = $this->prophesize(ZoneInterface::class)->reveal();
        $taxRate = $this->prophesize(TaxRateInterface::class);
        $taxRate->isIncludedInPrice()->willReturn(true);

        $channel = $this->prophesize(ChannelInterface::class);
        $channel->getDefaultTaxZone()->willReturn($zone);

        $context = ['channel' => $channel->reveal(), 'vat_context_aware' => true];
        $basePrice = 1230;
        $taxAmount = 230;
        $expectedPrice = $basePrice - $taxAmount;

        $this->decoratedCalculator->calculate($productVariant, $context)->willReturn($basePrice);
        $this->taxRateResolver->resolve($productVariant, ['zone' => $zone])->willReturn($taxRate->reveal());
        $this->taxCalculator->calculate($basePrice, $taxRate->reveal())->willReturn($taxAmount);
        $this->vatContext->displayWithVat()->willReturn(false);

        $result = $this->calculator->calculate($productVariant, $context);

        $this->assertSame($expectedPrice, $result);
    }

    /** @test */
    public function it_returns_original_price_unchanged_when_displaying_with_vat_and_tax_included_in_price(): void
    {
        $productVariant = $this->prophesize(ProductVariantInterface::class)->reveal();
        $zone = $this->prophesize(ZoneInterface::class)->reveal();
        $taxRate = $this->prophesize(TaxRateInterface::class);
        $taxRate->isIncludedInPrice()->willReturn(true);

        $channel = $this->prophesize(ChannelInterface::class);
        $channel->getDefaultTaxZone()->willReturn($zone);

        $context = ['channel' => $channel->reveal(), 'vat_context_aware' => true];
        $basePrice = 1230;
        $taxAmount = 230;

        $this->decoratedCalculator->calculate($productVariant, $context)->willReturn($basePrice);
        $this->taxRateResolver->resolve($productVariant, ['zone' => $zone])->willReturn($taxRate->reveal());
        $this->taxCalculator->calculate($basePrice, $taxRate->reveal())->willReturn($taxAmount);
        $this->vatContext->displayWithVat()->willReturn(true);

        $result = $this->calculator->calculate($productVariant, $context);

        $this->assertSame($basePrice, $result);
    }

    /** @test */
    public function it_returns_original_price_unchanged_when_not_displaying_with_vat_and_tax_not_included_in_price(): void
    {
        $productVariant = $this->prophesize(ProductVariantInterface::class)->reveal();
        $zone = $this->prophesize(ZoneInterface::class)->reveal();
        $taxRate = $this->prophesize(TaxRateInterface::class);
        $taxRate->isIncludedInPrice()->willReturn(false);

        $channel = $this->prophesize(ChannelInterface::class);
        $channel->getDefaultTaxZone()->willReturn($zone);

        $context = ['channel' => $channel->reveal(), 'vat_context_aware' => true];
        $basePrice = 1000;
        $taxAmount = 230;

        $this->decoratedCalculator->calculate($productVariant, $context)->willReturn($basePrice);
        $this->taxRateResolver->resolve($productVariant, ['zone' => $zone])->willReturn($taxRate->reveal());
        $this->taxCalculator->calculate($basePrice, $taxRate->reveal())->willReturn($taxAmount);
        $this->vatContext->displayWithVat()->willReturn(false);

        $result = $this->calculator->calculate($productVariant, $context);

        $this->assertSame($basePrice, $result);
    }

    /** @test */
    public function it_rounds_the_tax_amount_returned_by_the_tax_calculator(): void
    {
        $productVariant = $this->prophesize(ProductVariantInterface::class)->reveal();
        $zone = $this->prophesize(ZoneInterface::class)->reveal();
        $taxRate = $this->prophesize(TaxRateInterface::class);
        $taxRate->isIncludedInPrice()->willReturn(false);

        $channel = $this->prophesize(ChannelInterface::class);
        $channel->getDefaultTaxZone()->willReturn($zone);

        $context = ['channel' => $channel->reveal(), 'vat_context_aware' => true];
        $basePrice = 1000;

        $this->decoratedCalculator->calculate($productVariant, $context)->willReturn($basePrice);
        $this->taxRateResolver->resolve($productVariant, ['zone' => $zone])->willReturn($taxRate->reveal());
        $this->taxCalculator->calculate($basePrice, $taxRate->reveal())->willReturn(219.8);
        $this->vatContext->displayWithVat()->willReturn(true);

        $result = $this->calculator->calculate($productVariant, $context);

        $this->assertSame(1220, $result);
    }

    /** @test */
    public function it_delegates_calculate_original_to_decorated_calculator_and_applies_vat_rules(): void
    {
        $productVariant = $this->prophesize(ProductVariantInterface::class)->reveal();
        $zone = $this->prophesize(ZoneInterface::class)->reveal();
        $taxRate = $this->prophesize(TaxRateInterface::class);
        $taxRate->isIncludedInPrice()->willReturn(false);

        $channel = $this->prophesize(ChannelInterface::class);
        $channel->getDefaultTaxZone()->willReturn($zone);

        $context = ['channel' => $channel->reveal(), 'vat_context_aware' => true];
        $basePrice = 1000;
        $taxAmount = 230;
        $expectedPrice = $basePrice + $taxAmount;

        $this->decoratedCalculator->calculateOriginal($productVariant, $context)->willReturn($basePrice);
        $this->taxRateResolver->resolve($productVariant, ['zone' => $zone])->willReturn($taxRate->reveal());
        $this->taxCalculator->calculate($basePrice, $taxRate->reveal())->willReturn($taxAmount);
        $this->vatContext->displayWithVat()->willReturn(true);

        $result = $this->calculator->calculateOriginal($productVariant, $context);

        $this->assertSame($expectedPrice, $result);
    }

    /** @test */
    public function it_applies_the_vat_rules_to_the_lowest_price_before_a_discount(): void
    {
        $productVariant = $this->prophesize(ProductVariantInterface::class)->reveal();
        $zone = $this->prophesize(ZoneInterface::class)->reveal();
        $taxRate = $this->prophesize(TaxRateInterface::class);
        $taxRate->isIncludedInPrice()->willReturn(false);

        $channel = $this->prophesize(ChannelInterface::class);
        $channel->getDefaultTaxZone()->willReturn($zone);

        $context = ['channel' => $channel->reveal(), 'vat_context_aware' => true];

        $this->taxRateResolver->resolve($productVariant, ['zone' => $zone])->willReturn($taxRate->reveal());
        $this->taxCalculator->calculate(1000, $taxRate->reveal())->willReturn(230);
        $this->vatContext->displayWithVat()->willReturn(true);

        $this->assertSame(1230, $this->calculatorWithLowestPrice(1000)->calculateLowestPriceBeforeDiscount($productVariant, $context));
        $this->assertSame(1000, $this->calculatorWithLowestPrice(1000)->calculateLowestPriceBeforeDiscount($productVariant, ['channel' => $channel->reveal()]), 'without the VAT context');
    }

    /** @test */
    public function it_returns_no_lowest_price_before_a_discount_when_the_decorated_calculator_has_none(): void
    {
        $productVariant = $this->prophesize(ProductVariantInterface::class)->reveal();
        $context = ['channel' => $this->prophesize(ChannelInterface::class)->reveal(), 'vat_context_aware' => true];

        $this->assertNull($this->calculatorWithLowestPrice(null)->calculateLowestPriceBeforeDiscount($productVariant, $context));
        // Sylius 1.12's calculator does not know the method
        $this->assertNull($this->calculator->calculateLowestPriceBeforeDiscount($productVariant, $context));
    }

    private function calculatorWithLowestPrice(?int $lowestPrice): ProductVariantPricesCalculator
    {
        return new ProductVariantPricesCalculator(
            new LowestPriceCalculator($lowestPrice),
            $this->taxRateResolver->reveal(),
            $this->taxCalculator->reveal(),
            $this->vatContext->reveal(),
        );
    }
}
