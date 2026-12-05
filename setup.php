
<?php
session_start();

// Temporary sample products
if (!isset($_SESSION['products'])) {

    $_SESSION['products'] = [

        1 => [
            'id' => 1,
            'name' => 'Jollof Rice',
            'price' => 35,
            'vendor_id' => 101
        ],

        2 => [
            'id' => 2,
            'name' => 'Sobolo',
            'price' => 10,
            'vendor_id' => 102
        ],

        3 => [
            'id' => 3,
            'name' => 'Bead Bracelet',
            'price' => 25,
            'vendor_id' => 103
        ],

        4 => [
            'id' => 4,
            'name' => 'Body Lotion',
            'price' => 40,
            'vendor_id' => 101
        ]
    ];
}

// Temporary shopping cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Temporary order storage
if (!isset($_SESSION['orders'])) {
    $_SESSION['orders'] = [];
}

// Demo user
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['role'] = 'buyer';
}

?>
