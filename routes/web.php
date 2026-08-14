<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\FakePaymentController;
use App\Http\Controllers\GeminiKeySetupController;
use App\Http\Controllers\LegacyRedirectController;
use App\Http\Controllers\MonoPaymentController;
use App\Http\Controllers\NovaPoshtaController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\VirtualTryOnController;
use App\Http\Controllers\WayForPayPaymentController;
use App\Http\Middleware\ProtectStaging;
use App\Models\Order;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', [StoreController::class, 'home'])->name('home');
Route::get('/shop/tov/{legacyId}/{legacySlug?}', [LegacyRedirectController::class, 'product'])
    ->whereNumber('legacyId')
    ->name('legacy.products.show');
Route::get('/shop/cat/{legacyCategoryId}/{legacySlug?}', [LegacyRedirectController::class, 'category'])
    ->whereNumber('legacyCategoryId')
    ->name('legacy.categories.show');
foreach (array_keys(config('legacy_redirects.pages')) as $legacyPath) {
    Route::get($legacyPath, [LegacyRedirectController::class, 'page']);
}
Route::get('/internal/gemini-key/setup', [GeminiKeySetupController::class, 'show'])->middleware('signed')->name('gemini-key.setup');
Route::post('/internal/gemini-key/setup', [GeminiKeySetupController::class, 'store'])->middleware(['signed', 'throttle:5,1'])->name('gemini-key.store');
Route::get('/catalog', [StoreController::class, 'catalog'])->name('catalog');
Route::get('/categories/{category:slug}', [StoreController::class, 'category'])->name('categories.show');
Route::get('/products/{product:slug}', [StoreController::class, 'product'])->name('products.show');
Route::post('/products/{product:slug}/virtual-try-on', [VirtualTryOnController::class, 'store'])->middleware('throttle:virtual-try-on-submissions')->name('virtual-try-ons.store');
Route::get('/virtual-try-ons/{tryOn:token}', [VirtualTryOnController::class, 'status'])->middleware('throttle:60,1')->name('virtual-try-ons.status');
Route::get('/virtual-try-ons/{tryOn:token}/result', [VirtualTryOnController::class, 'result'])->middleware('throttle:30,1')->name('virtual-try-ons.result');
Route::get('/api/delivery/nova-poshta/cities', [NovaPoshtaController::class, 'cities'])->middleware('throttle:60,1');
Route::get('/api/delivery/nova-poshta/warehouses', [NovaPoshtaController::class, 'warehouses'])->middleware('throttle:60,1');
Route::get('/information/{slug}', function (string $slug) {
    $pages = [
        'about' => [
            'title' => 'Про бренд',
            'sections' => [
                ['heading' => null, 'paragraphs' => [
                    'Вітаємо Вас! Ми Марія та Філіп Сокольські — засновники бренду LAMARI.',
                    'LAMARI — молодий український бренд авторських прикрас ручної роботи, заснований у 2020 році. Мрія та хобі Марії переросли в сімейний бізнес завдяки вдалому сімейному тандему.',
                ]],
                ['heading' => 'Приділяємо якості найбільше уваги', 'paragraphs' => [
                    'Виготовляємо прикраси лише з натуральних перлин, каміння та фурнітури найвищої якості. Постійно вдосконалюємо матеріали та покриття.',
                    'Усі прикраси створені за авторськими ідеями нашої команди. Також ми маємо змогу виконувати індивідуальні замовлення.',
                ]],
                ['heading' => 'Що нас надихає', 'paragraphs' => [
                    'Наше натхнення — клієнти, які обирають Lamari. Найприємніше отримувати відгуки та знати, що наші прикраси стають частиною свят, подарунків і важливих подій.',
                ]],
                ['heading' => 'Окрема увага пакуванню', 'paragraphs' => [
                    'Усі замовлення ми безкоштовно пакуємо у подарункову брендовану коробку, щоб прикраси було приємно отримувати, зберігати та дарувати.',
                ]],
            ],
        ],
        'care' => [
            'title' => 'Як доглядати за прикрасами',
            'sections' => [
                ['heading' => null, 'paragraphs' => [
                    'Догляд залежить від матеріалів конкретної прикраси, тому перед носінням радимо переглянути склад у картці товару.',
                ]],
                ['heading' => 'Нержавіюча сталь у срібному кольорі', 'paragraphs' => [
                    'Прикраси з нержавіючої сталі витривалі та добре підходять для щоденного носіння. У звичних повсякденних умовах їх можна носити, не знімаючи. За потреби прикрасу можна очистити м’якою серветкою з мікрофібри. Бережіть її лише від ударів, подряпин і надмірного натягу.',
                ]],
                ['heading' => 'Нержавіюча сталь у золотому кольорі', 'paragraphs' => [
                    'Для золотого кольору використовується стійке PVD-покриття, яке добре витримує щоденне носіння та довго зберігає свій вигляд. Такі прикраси також можна носити щодня, не знімаючи у звичних повсякденних умовах. Не наносьте парфуми безпосередньо на прикрасу та зберігайте її окремо від предметів, які можуть подряпати поверхню.',
                ]],
                ['heading' => 'Латунь із позолотою або родієвим покриттям', 'paragraphs' => [
                    'Покриття надає прикрасам виразного золотого або срібного відтінку та добре зберігає свій вигляд за звичайного дбайливого догляду. Щоб прикраса довше залишалася красивою, радимо знімати її перед душем, ванною, басейном і тренуванням, уникати прямого контакту з водою, парфумами, кремами та іншою косметикою. Легке забруднення можна обережно прибрати сухою м’якою серветкою. Зберігайте прикрасу в сухому місці окремо від інших виробів.',
                ]],
                ['heading' => 'Культивовані перлини', 'paragraphs' => [
                    'Уникайте контакту перлин із парфумами, лаком для волосся та агресивною косметикою. Після носіння обережно протріть їх сухою м’якою тканиною. Не використовуйте абразивні засоби та зберігайте прикрасу так, щоб перлини не дряпалися об металеві предмети.',
                ]],
                ['heading' => 'Натуральне каміння та ювелірне скло', 'paragraphs' => [
                    'Бережіть прикраси від падінь і сильних ударів. Очищуйте їх м’якою сухою або ледь вологою тканиною, не використовуючи агресивну побутову хімію. Після вологого очищення витріть прикрасу насухо.',
                ]],
                ['heading' => 'Загальні рекомендації', 'paragraphs' => [
                    'Зберігайте прикраси в сухому місці, наприклад у коробочці Lamari. Не тягніть із надмірною силою за ланцюжок, тросик або застібку. Навіть найвитриваліші матеріали довше зберігають гарний вигляд, якщо берегти їх від солоної та хлорованої води, агресивної косметики й сильних механічних пошкоджень.',
                ]],
            ],
        ],
        'delivery' => [
            'title' => 'Доставка і оплата',
            'sections' => [
                ['heading' => 'Доставка товару', 'paragraphs' => [
                    'Замовлення Україною доставляємо Новою Поштою у відділення або кур’єром. Більшість замовлень відправляємо протягом 1–2 робочих днів, вартість доставки визначається за тарифами перевізника.',
                    'Для закордонної доставки обираємо оптимальний варіант залежно від країни, вартості та строків.',
                ]],
                ['heading' => 'Оплата товару', 'paragraphs' => [
                    'Оплатити замовлення можна банківською карткою, через Apple Pay або Google Pay. Також доступні замовлення за передплатою та оплата частинами.',
                    'Після успішної оплати на вказану електронну пошту надходить електронний чек з інформацією про замовлення.',
                ]],
                ['heading' => 'Пакування', 'paragraphs' => [
                    'Усі замовлення безкоштовно пакуємо у подарункову брендовану коробочку.',
                ]],
            ],
        ],
        'returns' => [
            'title' => 'Повернення та обмін',
            'sections' => [[
                'heading' => null,
                'paragraphs' => ['Ви можете обміняти або повернути товар протягом 14 днів за таких умов:'],
                'items' => [
                    'Товар не носили, він не має пошкоджень та сторонніх запахів.',
                    'Упакування збережене у повній цілісності.',
                    'Поштові витрати сплачує покупець.',
                ],
            ]],
        ],
        'contacts' => [
            'title' => 'Контакти',
            'sections' => [[
                'heading' => null,
                'paragraphs' => [
                    'Наша адреса: Україна.',
                    'Наші спеціалісти на зв’язку щоденно з 9:00 до 18:00.',
                    'Телефон: +38 063 546 39 54 (Viber/Telegram).',
                    'Електронна пошта: jewelrylamari@gmail.com.',
                    'Маєте запитання, зауваження чи пропозиції? Зв’яжіться з нами — будемо вдячні за зворотний зв’язок.',
                ],
            ]],
        ],
        'cooperation' => [
            'title' => 'Співпраця',
            'sections' => [
                ['heading' => 'Оптова співпраця разом з LAMARI', 'paragraphs' => [
                    'Запрошуємо до партнерства магазини та шоуруми, які хочуть додати до асортименту авторські прикраси ручної роботи.',
                    'Для отримання партнерських умов напишіть нам на jewelrylamari@gmail.com або зателефонуйте за номером +38 063 546 39 54.',
                ]],
                ['heading' => 'Креативні колаборації', 'paragraphs' => [
                    'Ми цінуємо унікальні ідеї та любимо створювати нові проєкти разом із брендами, дизайнерами та інфлюенсерами.',
                ]],
                ['heading' => 'Кому підходить співпраця', 'items' => [
                    'Магазинам одягу, взуття, сумок і косметики.',
                    'Організаторам заходів та подій.',
                    'Компаніям для корпоративних замовлень і подарунків.',
                    'Іншим брендам, дизайнерам та інфлюенсерам.',
                ]],
            ],
        ],
        'offer' => [
            'title' => 'Публічна оферта',
            'sections' => [
                ['heading' => 'Публічний договір (оферта)', 'paragraphs' => [
                    'Цей договір є офіційною публічною пропозицією Продавця ФОП Панасенко Віра Анатоліївна, ЄДРПОУ 3763506788, укласти договір купівлі-продажу товарів, представлених в інтернет-магазині.',
                    'Оформлюючи замовлення, Покупець приймає умови оформлення, оплати, доставки, повернення товару та інші умови цього договору.',
                ]],
                ['heading' => '1. Визначення термінів', 'paragraphs' => [
                    'Публічна оферта — пропозиція Продавця укласти договір купівлі-продажу дистанційним способом. Товар — об’єкт угоди, обраний Покупцем і доданий до кошика. Покупець — фізична або юридична особа, яка оформлює замовлення.',
                ]],
                ['heading' => '2. Предмет договору', 'paragraphs' => [
                    'Продавець зобов’язується передати Товар у власність Покупця, а Покупець — оплатити та прийняти його на умовах цього договору.',
                ]],
                ['heading' => '3. Оформлення, оплата і доставка', 'paragraphs' => [
                    'Замовлення оформлюється через кошик сайту або за контактами магазину. Найменування, кількість, артикул і ціна Товару зазначаються у замовленні. Оплата та доставка здійснюються способами, доступними під час оформлення.',
                ]],
                ['heading' => '4. Повернення та відповідальність', 'paragraphs' => [
                    'Обмін і повернення здійснюються відповідно до чинного законодавства України та умов, наведених на сторінці «Повернення та обмін».',
                ]],
            ],
        ],
        'privacy' => [
            'title' => 'Політика обробки даних',
            'sections' => [
                ['heading' => '1. Загальні положення', 'paragraphs' => [
                    'Ми обробляємо персональні дані відповідно до Закону України «Про захист персональних даних». До персональних даних можуть належати ім’я, прізвище, email, телефон, адреса доставки, IP-адреса та платіжна інформація.',
                ]],
                ['heading' => '2. Мета збору даних', 'paragraphs' => [
                    'Дані використовуються для оформлення та виконання замовлень, надання послуг, відповідей на запитання і, за згодою користувача, інформування про новини та акції.',
                ]],
                ['heading' => '3. Надання доступу до інформації', 'paragraphs' => [
                    'Передача конфіденційної інформації третім особам можлива за згодою користувача або у випадках, передбачених законодавством України.',
                ]],
                ['heading' => '4. Захист інформації', 'paragraphs' => [
                    'Ми вживаємо необхідних організаційних і технічних заходів для захисту даних від несанкціонованого доступу, зміни, розкриття або знищення.',
                ]],
                ['heading' => '5. Зміни політики', 'paragraphs' => [
                    'Зміни до цієї політики публікуються на цій сторінці. Щодо доступу, зміни або видалення персональних даних звертайтеся за контактами, вказаними на сайті.',
                ]],
            ],
        ],
    ];

    abort_unless(isset($pages[$slug]), 404);

    return Inertia::render('Information', $pages[$slug]);
})->name('information.show');
Route::get('/cart', [CartController::class, 'show'])->name('cart.show');
Route::post('/cart/{variant}', [CartController::class, 'add'])->name('cart.add');
Route::post('/cart/{variant}/bundle', [CartController::class, 'addBundle'])->name('cart.bundle');
Route::put('/cart/{variant}', [CartController::class, 'update'])->name('cart.update');
Route::put('/cart/{variant}/variant', [CartController::class, 'changeVariant'])->name('cart.variant');
Route::delete('/cart/{variant}', [CartController::class, 'remove'])->name('cart.remove');
Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout/promo-code', [CheckoutController::class, 'applyPromo'])->name('checkout.promo.apply');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::get('/payments/fake/{payment}', [FakePaymentController::class, 'show'])->name('payments.fake.show');
Route::post('/payments/fake/{payment}/pay', [FakePaymentController::class, 'pay'])->name('payments.fake.pay');
Route::post('/payments/fake/callback', [FakePaymentController::class, 'callback'])->withoutMiddleware([PreventRequestForgery::class]);
Route::get('/payments/mono/return/{payment}', [MonoPaymentController::class, 'return'])->name('payments.mono.return');
Route::post('/payments/mono/webhook', [MonoPaymentController::class, 'webhook'])
    ->withoutMiddleware([PreventRequestForgery::class, ProtectStaging::class])
    ->middleware('throttle:120,1')
    ->name('payments.mono.webhook');
Route::get('/payments/wayforpay/return/{payment}', [WayForPayPaymentController::class, 'return'])->name('payments.wayforpay.return');
Route::post('/payments/wayforpay/webhook', [WayForPayPaymentController::class, 'webhook'])
    ->withoutMiddleware([PreventRequestForgery::class, ProtectStaging::class])
    ->middleware('throttle:120,1')
    ->name('payments.wayforpay.webhook');
Route::get('/payments/wayforpay/{payment}', [WayForPayPaymentController::class, 'checkout'])->name('payments.wayforpay.checkout');
Route::get('/orders/{order}/thank-you', fn (Order $order) => Inertia::render('ThankYou', ['order' => $order]))->name('orders.thank-you');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap']);
Route::get('/robots.txt', [SeoController::class, 'robots']);
