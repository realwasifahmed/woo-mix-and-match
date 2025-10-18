<?php

/**
 * Plugin Name: Woo Mix & Match
 * Description: Woo Mix & Match allows you to create customizable product bundles in WooCommerce. Customers can mix and match multiple products into a single box using the shortcode [woo_mix_and_match_product].
 * Version: 1.1
 * Author: Wasif Ahmed
 * Author URI: https://wasifcode.com
 * Text Domain: woomixandmatch
 */


if (!defined('ABSPATH')) exit or die("what are you doing hooman?");

require_once __DIR__ . '/vendor/autoload.php';

require_once __DIR__ . '/src/hooks.php';
