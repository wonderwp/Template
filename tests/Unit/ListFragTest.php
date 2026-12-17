<?php

declare(strict_types=1);

namespace WonderWp\Component\Template\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WonderWp\Component\HttpFoundation\Request;
use WonderWp\Component\Template\Views\VueFrag;

/**
 * Proof test for TPL-007 (D4, point 2): the list fragment tried to wp_redirect() to the last
 * page after it had already printed HTML (headers already sent: the redirect never happens, and
 * without exit the page would keep rendering if it somehow did). Also covers the screen id escape
 * and reading 'page' from the shared Request instead of the $_GET superglobal directly.
 */
final class ListFragTest extends TestCase
{
    private const TEMPLATE = __DIR__ . '/../../src/frags/t_list.php';

    protected function setUp(): void
    {
        $GLOBALS['wwp_test_redirect_calls'] = [];
    }

    private function fakeListTable(int $totalPages): object
    {
        return new class ($totalPages) {
            private int $totalPages;

            public function __construct(int $totalPages)
            {
                $this->totalPages = $totalPages;
            }

            public function get_pagenum()
            {
                return 999;
            }

            public function prepare_items()
            {
            }

            public function get_pagination_arg($key)
            {
                return $key === 'total_pages' ? $this->totalPages : 0;
            }

            public function display()
            {
                echo '<table class="rendered"></table>';
            }
        };
    }

    public function testNoRedirectIsAttemptedPastTheLastPage(): void
    {
        $GLOBALS['wwp_test_screen'] = (object) ['id' => 'x" onclick="y'];
        Request::setInstance(Request::create('/wp-admin/admin.php?page=demo&paged=999', 'GET'));

        $frag = new VueFrag(self::TEMPLATE);
        ob_start();
        $html = null;
        try {
            $frag->render(['listTableInstance' => $this->fakeListTable(3)]);
        } finally {
            $html = ob_get_clean();
        }

        $this->assertSame([], $GLOBALS['wwp_test_redirect_calls']);
        $this->assertStringContainsString('<table class="rendered">', $html);
    }

    public function testScreenIdIsEscaped(): void
    {
        $GLOBALS['wwp_test_screen'] = (object) ['id' => 'x" onclick="y'];
        Request::setInstance(Request::create('/wp-admin/admin.php?page=demo', 'GET'));

        $frag = new VueFrag(self::TEMPLATE);
        ob_start();
        $frag->render(['listTableInstance' => $this->fakeListTable(1)]);
        $html = ob_get_clean();

        $this->assertStringContainsString('data-screen="x&quot; onclick=&quot;y"', $html);
    }

    public function testPageParamComesFromTheSharedRequestNotTheSuperglobal(): void
    {
        $GLOBALS['wwp_test_screen'] = (object) ['id' => 'x'];
        Request::setInstance(Request::create('/wp-admin/admin.php?page=demo', 'GET'));
        unset($_GET['page']);

        $frag = new VueFrag(self::TEMPLATE);
        ob_start();
        $frag->render(['listTableInstance' => $this->fakeListTable(1)]);
        $html = ob_get_clean();

        $this->assertStringContainsString('name="page" value="demo"', $html);
    }
}
