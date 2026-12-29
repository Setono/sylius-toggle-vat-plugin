<?php

declare(strict_types=1);

namespace Setono\SyliusToggleVatPlugin\Tests\Twig;

use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;
use Setono\SyliusToggleVatPlugin\Calculator\ProductVariantPricesCalculator;
use Setono\SyliusToggleVatPlugin\Context\DefaultVatContext;
use Setono\SyliusToggleVatPlugin\Tests\Calculator\LowestPriceCalculator;
use Setono\SyliusToggleVatPlugin\Twig\PriceExtension;
use Sylius\Bundle\CoreBundle\Templating\Helper\PriceHelper;
use Sylius\Bundle\CoreBundle\Twig\PriceExtension as BasePriceExtension;
use Sylius\Component\Addressing\Model\ZoneInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Component\Core\Model\TaxRateInterface;
use Sylius\Component\Taxation\Calculator\CalculatorInterface;
use Sylius\Component\Taxation\Resolver\TaxRateResolverInterface;

/**
 * Sylius' lowest price filters, which came with Sylius 1.13, through Sylius' own extension and this plugin's calculator
 */
final class PriceExtensionLowestPriceTest extends TestCase
{
    use ProphecyTrait;

    /** @test */
    public function it_gives_the_lowest_price_with_vat(): void
    {
        self::assertSame(1250, $this->call('sylius_calculate_lowest_price', 1000));
        self::assertTrue($this->call('sylius_has_lowest_price', 1000));
    }

    /** @test */
    public function it_says_when_there_is_no_lowest_price(): void
    {
        self::assertNull($this->call('sylius_calculate_lowest_price', null));
        self::assertFalse($this->call('sylius_has_lowest_price', null));
    }

    /**
     * Calls the filter for a variant that has the given lowest price, with 25 % VAT
     *
     * @psalm-suppress DeprecatedClass Sylius 1.14 deprecates the PriceHelper, which Sylius 1.12's extension needs
     */
    private function call(string $name, ?int $lowestPrice): mixed
    {
        $variant = $this->prophesize(ProductVariantInterface::class)->reveal();
        $zone = $this->prophesize(ZoneInterface::class)->reveal();
        $channel = $this->prophesize(ChannelInterface::class);
        $channel->getDefaultTaxZone()->willReturn($zone);
        $taxRate = $this->prophesize(TaxRateInterface::class);
        $taxRate->isIncludedInPrice()->willReturn(false);
        $taxRateResolver = $this->prophesize(TaxRateResolverInterface::class);
        $taxRateResolver->resolve($variant, ['zone' => $zone])->willReturn($taxRate->reveal());
        $taxCalculator = $this->prophesize(CalculatorInterface::class);
        $taxCalculator->calculate(1000, $taxRate->reveal())->willReturn(250);

        $calculator = new ProductVariantPricesCalculator(
            new LowestPriceCalculator($lowestPrice),
            $taxRateResolver->reveal(),
            $taxCalculator->reveal(),
            new DefaultVatContext(true),
        );

        foreach ((new PriceExtension(new BasePriceExtension(new PriceHelper($calculator))))->getFilters() as $filter) {
            if ($name === $filter->getName()) {
                $callable = $filter->getCallable();
                self::assertIsCallable($callable);

                return $callable($variant, ['channel' => $channel->reveal()]);
            }
        }

        self::markTestSkipped(sprintf('This version of Sylius has no %s filter', $name));
    }
}
