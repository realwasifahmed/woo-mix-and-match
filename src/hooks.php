<?php

use WooMixAndMatch\controllers\AddToCart;
use WooMixAndMatch\controllers\Products;
use WooMixAndMatch\controllers\ThankYou;
use WooMixAndMatch\controllers\WooCommerce;

add_action('plugins_loaded', [WooCommerce::class, 'init']);
add_action('plugins_loaded', [Products::class, 'init']);
add_action('plugins_loaded', [AddToCart::class, 'init']);
add_action('plugin_loaded', [ThankYou::class, 'init']);
