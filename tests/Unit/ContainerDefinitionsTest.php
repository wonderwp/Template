<?php

declare(strict_types=1);

namespace WonderWp\Component\Template\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WonderWp\Component\DependencyInjection\Container;
use WonderWp\Component\Template\Views\AdminVue;
use WonderWp\Component\Template\Views\EditAdminView;
use WonderWp\Component\Template\Views\ListAdminView;
use WonderWp\Component\Template\Views\OptionsAdminView;

/**
 * D3: the 4 views are reused across the same request's lifetime. registerFrags() ADDS fragments
 * to whatever the view already holds, so reading the same container key twice and calling
 * registerFrags() on each read accumulates fragments on the (shared) instance, which then renders
 * the header/tabs/body twice. A factory definition gives a fresh view on every read instead.
 */
final class ContainerDefinitionsTest extends TestCase
{
    protected function setUp(): void
    {
        require_once __DIR__ . '/../../init.php';
    }

    private function freshContainer(): Container
    {
        // The Container is a singleton: force a clean one before registering definitions.
        $ref = new \ReflectionProperty(Container::class, 'singletonInstance');
        $ref->setAccessible(true);
        $ref->setValue(null, null);

        $container = Container::getInstance();
        wwp_register_template_definitions_towards_container($container);

        return $container;
    }

    /** @return array<string, array{0: string, 1: class-string}> */
    public static function viewKeys(): array
    {
        return [
            'wwp.views.baseAdmin'    => ['wwp.views.baseAdmin', AdminVue::class],
            'wwp.views.listAdmin'    => ['wwp.views.listAdmin', ListAdminView::class],
            'wwp.views.editAdmin'    => ['wwp.views.editAdmin', EditAdminView::class],
            'wwp.views.optionsAdmin' => ['wwp.views.optionsAdmin', OptionsAdminView::class],
        ];
    }

    #[DataProvider('viewKeys')]
    public function testEachReadReturnsADistinctInstance(string $key, string $expectedClass): void
    {
        $container = $this->freshContainer();

        $first  = $container[$key];
        $second = $container[$key];

        $this->assertInstanceOf($expectedClass, $first);
        $this->assertNotSame($first, $second);
    }
}
