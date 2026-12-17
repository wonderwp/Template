<?php

declare(strict_types=1);

namespace WonderWp\Component\Template\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WonderWp\Component\Template\Tests\Fixtures\StubFormView;
use WonderWp\Component\Template\Views\VueFrag;

/**
 * Proof test for the D4 bundle (point 3): t_edit.php reads $notification with no isset()/empty()
 * guard. is_object($notification) alone still triggers a PHP "Undefined variable" warning when no
 * notification is passed, on every edit form that doesn't have one — the common case.
 * failOnWarning="true" in phpunit.xml.dist turns that warning into a test failure here.
 */
final class EditFragTest extends TestCase
{
    private const TEMPLATE = __DIR__ . '/../../src/frags/t_edit.php';

    public function testRenderingWithoutANotificationTriggersNoWarning(): void
    {
        $frag = new VueFrag(self::TEMPLATE);
        ob_start();
        $frag->render(['formView' => new StubFormView()]);
        $html = ob_get_clean();

        $this->assertStringContainsString('<form-marker>', $html);
    }
}
