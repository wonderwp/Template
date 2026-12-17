<?php
$request = \WonderWp\Component\HttpFoundation\Request::getInstance();

$current = $request->get('tab', 1);

$newParams = [
    'page' => $request->get('page'),
];

$request->query->remove('tab');
$baseUrl = $request->getBaseUrl() . '?' . http_build_query($newParams);

$tabs = !empty($values['tabs']) ? $values['tabs'] : [];
?>
<h2 class="nav-tab-wrapper">
    <?php
    foreach ($tabs as $tab => $tabInfos) {
        $class  = ($tab == $current) ? ' nav-tab-active' : '';
        $tabUrl = $baseUrl . '&tab=' . rawurlencode((string) $tab);
        echo '<a class="nav-tab' . esc_attr($class) . '" href="' . esc_url($tabUrl) . '">' . esc_html($tabInfos['libelle'] ?? '') . '</a>';
    }
    ?>
</h2>
