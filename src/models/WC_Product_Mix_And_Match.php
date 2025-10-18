<?php
namespace WooMixAndMatch\models;

use WC_Product;

class WC_Product_Mix_And_Match extends WC_Product {

    public function get_type() {
        return 'mix_and_match';
    }
}