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
}
