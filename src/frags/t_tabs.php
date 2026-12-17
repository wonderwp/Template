<?php
defined('ABSPATH') || exit;
$request = \WonderWp\Component\HttpFoundation\Request::getInstance();

// D4 (point 4): Request::get() is deprecated (Symfony 7.4) and reads query/request/attributes
// indiscriminately. query->all() never throws on an array value, unlike InputBag::get().
$query   = $request->query->all();
$current = isset($query['tab']) && is_scalar($query['tab']) ? (string) $query['tab'] : '1';

$newParams = [
    'page' => isset($query['page']) && is_scalar($query['page']) ? (string) $query['page'] : '',
];

$baseUrl = $request->getBaseUrl() . '?' . http_build_query($newParams);

// D4 (point 5) / TPL-008: read the $tabs variable extract() puts in scope, not $values['tabs']
// (VueFrag::render()'s raw argument), so tabs passed to the VueFrag's constructor are not ignored.
// No more $request->query->remove('tab'): it had no purpose here and hid 'tab' from any code
// that reads the shared Request after the tabs bar has rendered.
$tabs = !empty($tabs) && is_array($tabs) ? $tabs : [];
?>
<h2 class="nav-tab-wrapper">
    <?php
    foreach ($tabs as $tab => $tabInfos) {
        $class  = ((string) $tab === $current) ? ' nav-tab-active' : '';
        $tabUrl = $baseUrl . '&tab=' . rawurlencode((string) $tab);
        echo '<a class="nav-tab' . esc_attr($class) . '" href="' . esc_url($tabUrl) . '">' . esc_html($tabInfos['libelle'] ?? '') . '</a>';
    }
    ?>
</h2>
