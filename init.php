<?php

defined('ABSPATH') || exit;

use WonderWp\Component\DependencyInjection\Container;
use WonderWp\Component\Template\Views\AdminVue;
use WonderWp\Component\Template\Views\EditAdminView;
use WonderWp\Component\Template\Views\ListAdminView;
use WonderWp\Component\Template\Views\OptionsAdminView;

add_action('wonderwp.loader.load', 'wwp_register_template_definitions_towards_container', 10, 2);

function wwp_register_template_definitions_towards_container(Container $container)
{
    // D3: these views are stateful (registerFrags() adds to the fragments they already hold), and
    // a Pimple service closure is otherwise shared for the container's lifetime. factory() gives a
    // fresh view on every read, so a view used twice in the same request never renders its
    // fragments twice.
    $container['wwp.views.baseAdmin']    = $container->factory(function () {
        return new AdminVue();
    });
    $container['wwp.views.listAdmin']    = $container->factory(function () {
        return new ListAdminView();
    });
    $container['wwp.views.editAdmin']    = $container->factory(function () {
        return new EditAdminView();
    });
    $container['wwp.views.optionsAdmin'] = $container->factory(function () {
        return new OptionsAdminView();
    });
}
