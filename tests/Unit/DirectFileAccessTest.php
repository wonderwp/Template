<?php

declare(strict_types=1);

namespace WonderWp\Component\Template\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * TPL-009 (D6): requesting a package .php file directly over HTTP (common when vendor/ sits
 * under the web root) must not run any code or leak the server path. A plain CLI "php <file>" run,
 * with no WordPress and no ABSPATH defined, is the closest a Unit test can get to that without a
 * real web server.
 */
final class DirectFileAccessTest extends TestCase
{
    /** @return array<string, array{0: string}> */
    public static function phpFiles(): array
    {
        $root = dirname(__DIR__, 2);

        return [
            'init.php'               => [$root . '/init.php'],
            'frags/t_header.php'     => [$root . '/src/frags/t_header.php'],
            'frags/t_tabs.php'       => [$root . '/src/frags/t_tabs.php'],
            'frags/t_content.php'    => [$root . '/src/frags/t_content.php'],
            'frags/t_list.php'       => [$root . '/src/frags/t_list.php'],
            'frags/t_edit.php'       => [$root . '/src/frags/t_edit.php'],
            'frags/t_options.php'    => [$root . '/src/frags/t_options.php'],
            'frags/t_footer.php'     => [$root . '/src/frags/t_footer.php'],
            'tests/bootstrap.php'    => [$root . '/tests/bootstrap.php'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('phpFiles')]
    public function testFileProducesNoOutputAndNoFatalErrorWithoutAbspath(string $file): void
    {
        exec('php ' . escapeshellarg($file) . ' 2>&1', $output, $exitCode);

        $this->assertSame(0, $exitCode, implode("\n", $output));
        $this->assertSame([], $output);
    }
}
