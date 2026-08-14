<?php

return [
    // Removed products approved to fall back to their closest useful category.
    'products' => [
        45 => '/categories/chokers',
        199 => '/categories/necklaces',
        200 => '/categories/necklaces',
        240 => '/categories/necklaces',
        404 => '/categories/bracelets',
        522 => '/categories/chokers',
        523 => '/categories/earrings',
        765 => '/categories/earrings',
        853 => '/categories/earrings',
        869 => '/categories/necklaces',
        874 => '/categories/chains',
        875 => '/catalog',
        885 => '/categories/chains',
        890 => '/categories/chokers',
    ],

    // Old category IDs. A legacy `cat` query parameter takes precedence.
    'categories' => [
        6 => 'necklaces',
        7 => 'necklaces-pearls',
        8 => 'necklaces-chain',
        9 => 'necklaces-stones',
        48 => 'necklaces-crystal',

        11 => 'chokers',
        12 => 'chokers-pearls',
        13 => 'chokers-stones',
        14 => 'chokers-beads',
        47 => 'chokers-cords',
        49 => 'chokers-crystal',

        15 => 'earrings',
        16 => 'earrings-pearls',
        17 => 'earrings-stones',
        19 => 'earrings-basic',
        58 => 'earrings-zirconia',

        20 => 'chains',
        21 => 'chains-basic',
        22 => 'chains-pearls',
        23 => 'chains-stones',

        24 => 'bracelets',
        25 => 'bracelets-pearls',
        26 => 'bracelets-stones',
        27 => 'bracelets-beads',
        28 => 'bracelets-chain',
        50 => 'bracelets-crystal',

        29 => 'anklets',
        30 => 'anklets-pearls',
        31 => 'anklets-stones',
        32 => 'anklets-beads',
        33 => 'anklets-chain',

        34 => 'rings',
        35 => 'rings-pearls',
        36 => 'rings-stones',
        37 => 'rings-chain',
        57 => 'rings-accent',

        38 => 'sets',
        39 => 'sets-pearls',
        40 => 'sets-stones',
        41 => 'sets-chain',
        59 => 'sets-crystal',

        51 => 'summer-chokers',
        52 => 'summer-necklaces',
        53 => 'summer-chains',
        54 => 'summer-bracelets',
        55 => 'summer-earrings',
        56 => 'summer-sets',
        60 => 'pins',
        61 => 'summer-pins',
    ],

    // Retired/unknown collections approved to fall back to broader pages.
    'category_targets' => [
        10 => '/categories/necklaces',
        42 => '/catalog',
    ],

    'pages' => [
        '/shop/main' => '/catalog',
        '/shop/sales' => '/categories/sale',
        '/shop/cart' => '/cart',
        '/shop/choosen' => '/catalog',
        '/dostavka-i-oplata' => '/information/delivery',
        '/pro-brend' => '/information/about',
        '/contacts' => '/information/contacts',
        '/spivpracya-dlya-riteylu' => '/information/cooperation',
        '/publіchna-oferta' => '/information/offer',
        '/povernennya-ta-obmіn' => '/information/returns',
        '/polіtika-obrobki-danih' => '/information/privacy',
        '/doglyad-za-virobami' => '/information/care',
    ],
];
