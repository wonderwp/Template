<?php

declare(strict_types=1);

namespace WonderWp\Component\Template\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WonderWp\Component\HttpFoundation\Request;
use WonderWp\Component\Template\Views\VueFrag;

/**
 * Proof tests for TPL-001 (nonce + capability before saving), TPL-002 (escaping of displayed
 * values) and TPL-003 (a password field is never reflected back in the page).
 */
final class OptionsFragTest extends TestCase
{
    private const TEMPLATE = __DIR__ . '/../../src/frags/t_options.php';
    private const NONCE_ACTION = 'wwp_save_options';
    private const NONCE_NAME = '_wwp_options_nonce';

    protected function setUp(): void
    {
        $GLOBALS['wwp_test_options']         = [];
        $GLOBALS['wwp_test_update_calls']    = [];
        $GLOBALS['wwp_test_caps']            = [];
        $GLOBALS['wwp_test_translate_calls'] = [];
    }

    private function renderWithPost(array $post, array $options): string
    {
        $request = Request::create('/wp-admin/admin.php?page=demo', 'POST', $post);
        Request::setInstance($request);

        $frag = new VueFrag(self::TEMPLATE);
        ob_start();
        $frag->render(['options' => $options]);
        return ob_get_clean();
    }

    private function textOption(string $id, string $std = ''): array
    {
        return ['id' => $id, 'type' => 'text', 'name' => 'Name', 'desc' => 'Desc', 'std' => $std];
    }

    public function testPostWithoutNonceDoesNotSave(): void
    {
        $html = $this->renderWithPost(['saveOptions' => 'true', 'opt' => 'x'], [$this->textOption('opt')]);

        $this->assertSame([], $GLOBALS['wwp_test_update_calls']);
        $this->assertStringContainsString('not allowed', $html);
    }

    public function testValidNonceWithoutCapabilityDoesNotSave(): void
    {
        $GLOBALS['wwp_test_caps'] = ['edit_pages' => false];
        $html                     = $this->renderWithPost(
            ['saveOptions' => 'true', 'opt' => 'x', self::NONCE_NAME => 'n-' . self::NONCE_ACTION],
            [$this->textOption('opt')]
        );

        $this->assertSame([], $GLOBALS['wwp_test_update_calls']);
        $this->assertStringContainsString('not allowed', $html);
    }

    public function testValidNonceAndCapabilitySavesPresentFields(): void
    {
        $GLOBALS['wwp_test_caps'] = ['edit_pages' => true];
        $this->renderWithPost(
            ['saveOptions' => 'true', 'opt' => 'new value', self::NONCE_NAME => 'n-' . self::NONCE_ACTION],
            [$this->textOption('opt')]
        );

        $this->assertSame([['name' => 'opt', 'value' => 'new value']], $GLOBALS['wwp_test_update_calls']);
    }

    /**
     * D1 follow-up: the default capability is edit_pages, matching every known consumer's admin
     * menu (see WwpAdminChangerService::$DEFAULTMODULECAP). A page that wants a stricter check
     * can still pass 'optionsCapability' => 'manage_options' to render(); an edit_pages-only user
     * must then be rejected even though they'd pass the default check.
     */
    public function testOptionsCapabilityOverrideIsEnforced(): void
    {
        $GLOBALS['wwp_test_caps'] = ['edit_pages' => true, 'manage_options' => false];

        $request = Request::create('/wp-admin/admin.php?page=demo', 'POST', [
            'saveOptions' => 'true',
            'opt'         => 'new value',
            self::NONCE_NAME => 'n-' . self::NONCE_ACTION,
        ]);
        Request::setInstance($request);

        $frag = new VueFrag(self::TEMPLATE);
        ob_start();
        $frag->render(['options' => [$this->textOption('opt')], 'optionsCapability' => 'manage_options']);
        $html = ob_get_clean();

        $this->assertSame([], $GLOBALS['wwp_test_update_calls']);
        $this->assertStringContainsString('not allowed', $html);
    }

    public function testFieldAbsentFromPostIsNotWiped(): void
    {
        $GLOBALS['wwp_test_caps']    = ['edit_pages' => true];
        $GLOBALS['wwp_test_options'] = ['opt' => 'kept'];
        $this->renderWithPost(
            ['saveOptions' => 'true', self::NONCE_NAME => 'n-' . self::NONCE_ACTION],
            [$this->textOption('opt')]
        );

        $this->assertSame([], $GLOBALS['wwp_test_update_calls']);
        $this->assertSame('kept', $GLOBALS['wwp_test_options']['opt']);
    }

    public function testArrayValueInPostIsIgnoredWithoutThrowing(): void
    {
        $GLOBALS['wwp_test_caps'] = ['edit_pages' => true];
        $html                     = $this->renderWithPost(
            ['saveOptions' => 'true', 'opt' => ['x'], self::NONCE_NAME => 'n-' . self::NONCE_ACTION],
            [$this->textOption('opt')]
        );

        $this->assertSame([], $GLOBALS['wwp_test_update_calls']);
        $this->assertIsString($html);
    }

    public function testSelectValueOutsideDeclaredChoicesIsIgnored(): void
    {
        $GLOBALS['wwp_test_caps'] = ['edit_pages' => true];
        $select                   = ['id' => 'opt', 'type' => 'select', 'name' => 'N', 'std' => 'a', 'options' => ['a' => 'A', 'b' => 'B']];
        $this->renderWithPost(
            ['saveOptions' => 'true', 'opt' => 'not-a-choice', self::NONCE_NAME => 'n-' . self::NONCE_ACTION],
            [$select]
        );

        $this->assertSame([], $GLOBALS['wwp_test_update_calls']);
    }

    public function testCheckboxAbsentFromPostClearsIt(): void
    {
        $GLOBALS['wwp_test_caps']    = ['edit_pages' => true];
        $GLOBALS['wwp_test_options'] = ['opt' => 'true'];
        $checkbox                    = ['id' => 'opt', 'type' => 'checkbox', 'name' => 'N', 'desc' => 'D'];
        $this->renderWithPost(
            ['saveOptions' => 'true', self::NONCE_NAME => 'n-' . self::NONCE_ACTION],
            [$checkbox]
        );

        $this->assertSame([['name' => 'opt', 'value' => '']], $GLOBALS['wwp_test_update_calls']);
    }

    public function testBackslashesArePreserved(): void
    {
        $GLOBALS['wwp_test_caps'] = ['edit_pages' => true];
        $this->renderWithPost(
            ['saveOptions' => 'true', 'opt' => 'C:\\temp\\new', self::NONCE_NAME => 'n-' . self::NONCE_ACTION],
            [$this->textOption('opt')]
        );

        $this->assertSame([['name' => 'opt', 'value' => 'C:\\temp\\new']], $GLOBALS['wwp_test_update_calls']);
    }

    public function testPasswordFieldEmptyPostKeepsStoredValue(): void
    {
        $GLOBALS['wwp_test_caps']    = ['edit_pages' => true];
        $GLOBALS['wwp_test_options'] = ['api_key' => 'sk_live_123'];
        $password                    = ['id' => 'api_key', 'type' => 'password', 'name' => 'N', 'desc' => 'D'];
        $this->renderWithPost(
            ['saveOptions' => 'true', 'api_key' => '', self::NONCE_NAME => 'n-' . self::NONCE_ACTION],
            [$password]
        );

        $this->assertSame([], $GLOBALS['wwp_test_update_calls']);
        $this->assertSame('sk_live_123', $GLOBALS['wwp_test_options']['api_key']);
    }

    public function testPasswordValueIsNeverRendered(): void
    {
        $GLOBALS['wwp_test_options'] = ['api_key' => 'sk_live_123'];
        $password                    = ['id' => 'api_key', 'type' => 'password', 'name' => 'N', 'desc' => 'D'];

        Request::setInstance(Request::create('/wp-admin/admin.php?page=demo', 'GET'));
        $frag = new VueFrag(self::TEMPLATE);
        ob_start();
        $frag->render(['options' => [$password]]);
        $html = ob_get_clean();

        $this->assertStringNotContainsString('sk_live_123', $html);
    }

    public function testStoredTextValueIsEscapedOnDisplay(): void
    {
        $GLOBALS['wwp_test_options'] = ['opt' => '"><script>alert(1)</script>'];

        Request::setInstance(Request::create('/wp-admin/admin.php?page=demo', 'GET'));
        $frag = new VueFrag(self::TEMPLATE);
        ob_start();
        $frag->render(['options' => [$this->textOption('opt')]]);
        $html = ob_get_clean();

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&quot;&gt;&lt;script&gt;', $html);
    }

    public function testStoredTextareaValueIsEscapedOnDisplay(): void
    {
        $GLOBALS['wwp_test_options'] = ['opt' => '</textarea><script>alert(1)</script>'];
        $textarea                    = ['id' => 'opt', 'type' => 'textarea', 'name' => 'N', 'desc' => 'D', 'std' => '', 'options' => ['cols' => 40, 'rows' => 5]];

        Request::setInstance(Request::create('/wp-admin/admin.php?page=demo', 'GET'));
        $frag = new VueFrag(self::TEMPLATE);
        ob_start();
        $frag->render(['options' => [$textarea]]);
        $html = ob_get_clean();

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;/textarea&gt;', $html);
    }

    public function testNonceFieldIsPresentInOutput(): void
    {
        Request::setInstance(Request::create('/wp-admin/admin.php?page=demo', 'GET'));
        $frag = new VueFrag(self::TEMPLATE);
        ob_start();
        $frag->render(['options' => []]);
        $html = ob_get_clean();

        $this->assertStringContainsString(self::NONCE_NAME, $html);
    }

    /**
     * D4 (point 6): __($value['name']) / __($value['desc']) are called with no text domain, so
     * they can never actually be translated (WordPress ignores a translation registered under the
     * wrong domain) — the call just hides that the string is never translated. The label/desc
     * should be printed as-is; it is the caller's job to pass an already-translated string.
     */
    public function testLabelAndDescriptionAreNotPassedToTranslation(): void
    {
        Request::setInstance(Request::create('/wp-admin/admin.php?page=demo', 'GET'));
        $frag = new VueFrag(self::TEMPLATE);
        ob_start();
        $frag->render(['options' => [$this->textOption('opt')]]);
        ob_get_clean();

        $this->assertNotContains('Name', $GLOBALS['wwp_test_translate_calls']);
        $this->assertNotContains('Desc', $GLOBALS['wwp_test_translate_calls']);
    }

    /**
     * D4 (point 6): the submit button was hardcoded French ("Sauvegarder") with no text domain,
     * so it could never actually be translated either. Default to English, overridable per call.
     */
    public function testSubmitButtonDefaultsToSaveAndIsOverridable(): void
    {
        Request::setInstance(Request::create('/wp-admin/admin.php?page=demo', 'GET'));
        $frag = new VueFrag(self::TEMPLATE);
        ob_start();
        $frag->render(['options' => []]);
        $html = ob_get_clean();

        $this->assertStringNotContainsString('Sauvegarder', $html);
        $this->assertStringContainsString('value="Save"', $html);

        Request::setInstance(Request::create('/wp-admin/admin.php?page=demo', 'GET'));
        $frag = new VueFrag(self::TEMPLATE);
        ob_start();
        $frag->render(['options' => [], 'submitLabel' => 'Enregistrer']);
        $html = ob_get_clean();

        $this->assertStringContainsString('value="Enregistrer"', $html);
    }

    public function testSelectDoesNotMarkTwoOptionsSelected(): void
    {
        $GLOBALS['wwp_test_options'] = ['opt' => ''];
        $select                      = ['id' => 'opt', 'type' => 'select', 'name' => 'N', 'std' => 'a', 'options' => ['a' => 'A', 'b' => 'B']];

        Request::setInstance(Request::create('/wp-admin/admin.php?page=demo', 'GET'));
        $frag = new VueFrag(self::TEMPLATE);
        ob_start();
        $frag->render(['options' => [$select]]);
        $html = ob_get_clean();

        $this->assertSame(1, substr_count($html, 'selected="selected"'));
    }
}
