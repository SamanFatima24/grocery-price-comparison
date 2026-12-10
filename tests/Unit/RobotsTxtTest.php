<?php

namespace Tests\Unit;

use App\Scrapers\RobotsTxt;
use PHPUnit\Framework\TestCase;

class RobotsTxtTest extends TestCase
{
    private const CONTENT = <<<'TXT'
        User-agent: *
        Disallow: /checkout/
        Disallow: /catalogsearch/
        Disallow: /collections/*sort_by*
        Allow: /checkout/help

        User-agent: GroceryPriceComparisonBot
        Disallow: /private/
        TXT;

    public function test_generic_rules_apply_to_unknown_bots(): void
    {
        $robots = new RobotsTxt(self::CONTENT, 'SomeOtherBot/1.0');

        $this->assertTrue($robots->isAllowed('/groceries-pets/baking-cooking/rice'));
        $this->assertFalse($robots->isAllowed('/catalogsearch/result/?q=sugar'));
        $this->assertFalse($robots->isAllowed('/collections/rice?sort_by=price'));
        $this->assertTrue($robots->isAllowed('/checkout/help'), 'longest matching rule wins');
        $this->assertFalse($robots->isAllowed('/checkout/cart'));
    }

    public function test_a_group_for_our_user_agent_takes_precedence(): void
    {
        $robots = new RobotsTxt(self::CONTENT, 'GroceryPriceComparisonBot/1.0 (university project)');

        $this->assertFalse($robots->isAllowed('/private/page'));
        $this->assertTrue($robots->isAllowed('/catalogsearch/'), 'only our own group applies');
    }

    public function test_empty_robots_allows_everything(): void
    {
        $this->assertTrue((new RobotsTxt('', 'Bot'))->isAllowed('/anything'));
    }
}
