<?php

declare(strict_types=1);

namespace WonderWp\Component\Template\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WonderWp\Component\Template\Views\VueFrag;

final class VueFragTest extends TestCase
{
    public function testRenderIncludesTemplateValues(): void
    {
        $file = sys_get_temp_dir() . '/wwp-vue-frag-' . uniqid('', true) . '.php';
        file_put_contents($file, '<?php echo $greeting;');
        try {
            $frag = new VueFrag($file, ['greeting' => 'hi']);
            ob_start();
            $frag->render();
            $this->assertSame('hi', ob_get_clean());
        } finally {
            @unlink($file);
        }
    }

    /**
     * TPL-008 (D4): extract($params) without EXTR_SKIP overwrites render()'s own $values/$params
     * variables when a param is literally named 'values' or 'params', and throws on a 'this' key
     * ("Cannot re-assign $this"). The fragment should see its own params untouched either way.
     */
    public function testRenderDoesNotLetParamsOverwriteItsOwnVariables(): void
    {
        $file = sys_get_temp_dir() . '/wwp-vue-frag-' . uniqid('', true) . '.php';
        file_put_contents($file, '<?php echo gettype($values) . ":" . ($tabs[0] ?? "");');
        try {
            $frag = new VueFrag($file);
            ob_start();
            $frag->render(['values' => 'overwritten', 'this' => 'x', 'tabs' => ['from params']]);
            $this->assertSame('array:from params', ob_get_clean());
        } finally {
            @unlink($file);
        }
    }
}
