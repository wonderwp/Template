<?php

declare(strict_types=1);

namespace WonderWp\Component\Template\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WonderWp\Component\HttpFoundation\Request;
use WonderWp\Component\Template\Views\VueFrag;

/**
 * Proof test for TPL-004: tab labels and links are printed without escaping. Labels come from
 * the plugin's own code today, but a project could build one from external data (see TPL-004).
 */
final class TabsFragTest extends TestCase
{
    private const TEMPLATE = __DIR__ . '/../../src/frags/t_tabs.php';

    private function render(array $tabs, string $queryString = 'page=demo&tab=1'): string
    {
        $server  = ['SCRIPT_NAME' => '/wp-admin/admin.php', 'SCRIPT_FILENAME' => '/x/wp-admin/admin.php'];
        $request = Request::create('/wp-admin/admin.php?' . $queryString, 'GET', [], [], [], $server);
        Request::setInstance($request);

        $frag = new VueFrag(self::TEMPLATE);
        ob_start();
        $frag->render(['tabs' => $tabs]);
        return ob_get_clean();
    }

    public function testTabLabelIsEscaped(): void
    {
        $html = $this->render([1 => ['libelle' => '<img src=x onerror=alert(1)>']]);

        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringContainsString('&lt;img', $html);
    }

    public function testTabKeyIsEscapedInTheLink(): void
    {
        $html = $this->render(['x" onmouseover="alert(1)' => ['libelle' => 'Tab']]);

        $this->assertStringNotContainsString('" onmouseover="', $html);
    }

    /**
     * D4 (point 4): Request::get() is deprecated since Symfony 7.4 and throws BadRequestException
     * on an array value (?tab[]=1), instead of the 500 a plain array POST/GET gave before.
     */
    public function testArrayTabValueDoesNotThrow(): void
    {
        $html = $this->render([1 => ['libelle' => 'Tab']], 'page=demo&tab[]=1');

        $this->assertIsString($html);
    }

    /**
     * D4 (point 5): t_tabs.php removed 'tab' from the shared Request's query bag, so any code
     * reading it after the tabs bar rendered (a content fragment, a hook) no longer saw it.
     */
    public function testRenderingDoesNotMutateTheSharedRequest(): void
    {
        $this->render([1 => ['libelle' => 'Tab']], 'page=demo&tab=2');

        $this->assertSame('2', Request::getInstance()->query->get('tab'));
    }

    /**
     * D4 (point 5) / TPL-008: the fragment read $values['tabs'] (VueFrag::render()'s raw
     * argument) instead of the $tabs variable extract() puts in scope, so tabs set on the
     * VueFrag's constructor (as opposed to passed to render()) were silently ignored.
     */
    public function testTabsSetOnTheConstructorAreNotIgnored(): void
    {
        $server  = ['SCRIPT_NAME' => '/wp-admin/admin.php', 'SCRIPT_FILENAME' => '/x/wp-admin/admin.php'];
        Request::setInstance(Request::create('/wp-admin/admin.php?page=demo&tab=1', 'GET', [], [], [], $server));

        $frag = new VueFrag(self::TEMPLATE, ['tabs' => [1 => ['libelle' => 'From constructor']]]);
        ob_start();
        $frag->render();
        $html = ob_get_clean();

        $this->assertStringContainsString('From constructor', $html);
    }
}
