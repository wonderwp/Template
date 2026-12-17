<?php
defined('ABSPATH') || exit;
if (!empty($notifications)) {
    echo implode("\n", $notifications);
} ?>
<?php
$screen = get_current_screen();
?>
<div class="list-table-wrap" data-screen="<?php echo esc_attr($screen ? $screen->id : ''); ?>">
    <form method="get">
        <?php
        // TPL-007: read 'page' from the shared Request instead of $_GET directly.
        $pageParam = \WonderWp\Component\HttpFoundation\Request::getInstance()->query->all()['page'] ?? '';
        if (is_string($pageParam) && $pageParam !== '') {
            echo '<input type="hidden" name="page" value="' . esc_attr($pageParam) . '" />';
        }
        ?>
    <?php
    /** @var \WonderWp\Component\PluginSkeleton\ListTable\AbstractListTable $listTableInstance */
    $wp_list_table = $listTableInstance;
    $wp_list_table->prepare_items();

    // TPL-007: the previous wp_redirect() here ran after this fragment's own output, so it never
    // actually redirected (headers already sent) and had no exit if it somehow had. get_pagenum(),
    // called by display() below, already clamps to total_pages once prepare_items() has run.

    //Table of elements
    $wp_list_table->display();
    ?>
    </form>
</div>
