<?php

use App\Enums\TreePaymentMethod;
use App\Livewire\TreeOrders\OrderForm;
use App\Mail\TreeOrderPlaced;
use App\Models\TreeOrder;
use App\Models\User;
use App\TreeOrders\HelloAsso\HelloAssoShop;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

const SHOP_URL = 'https://www.helloasso.com/associations/ecole/boutiques/sapins';

beforeEach(function () {
    Mail::fake();
    Http::preventStrayRequests();

    config([
        'marche.timezone' => 'Europe/Paris',
        'trees.deadline' => '2026-11-29',
        'trees.sizes' => [
            ['key' => 'lutins', 'name' => 'Le sapin des lutins', 'height' => '80/100 cm', 'price' => 27],
            ['key' => 'grand', 'name' => 'Le grand sapin', 'height' => '150/175 cm', 'price' => 45],
        ],
        'trees.helloasso' => ['client_id' => null, 'client_secret' => null, 'organization_slug' => null, 'sandbox' => true, 'shop_url' => SHOP_URL],
    ]);
    $this->travelTo('2026-11-20 10:00:00');

    $this->user = User::factory()->create(['first_name' => 'Camille', 'last_name' => 'Martin', 'phone' => '06 11 22 33 44']);
    $this->actingAs($this->user);
});

test('the shop is used only without API credentials', function () {
    expect(app(HelloAssoShop::class)->url())->toBe(SHOP_URL);

    config(['trees.helloasso.client_id' => 'id', 'trees.helloasso.client_secret' => 'secret', 'trees.helloasso.organization_slug' => 'ecole']);
    expect(app(HelloAssoShop::class)->url())->toBeNull();

    config(['trees.helloasso.client_id' => null, 'trees.helloasso.shop_url' => '']);
    expect(app(HelloAssoShop::class)->url())->toBeNull();
});

test('ordering online records the order and shows what to pay in the shop', function () {
    Livewire::test(OrderForm::class)
        ->assertSee(__('trees.form.pay_on_shop'))
        ->set('quantities.lutins', 1)
        ->set('quantities.grand', 2)
        ->call('orderAndPay')
        ->assertNoRedirect()
        ->assertSet('shopOrderId', fn (int $id) => TreeOrder::query()->sole()->id === $id)
        ->assertSee(SHOP_URL)
        ->assertSee(__('trees.shop.pay_as', ['name' => 'Camille Martin']))
        ->assertSee("117\u{00A0}€", false);

    expect(TreeOrder::query()->sole())
        ->isPaid()->toBeFalse()
        ->helloasso_checkout_id->toBeNull();
});

test('a pending order shows the shop again', function () {
    $order = TreeOrder::factory()->for($this->user)->withLine('lutins', 1, 2700)->create();

    Livewire::test(OrderForm::class)
        ->call('pay', $order->id)
        ->assertNoRedirect()
        ->assertSet('shopOrderId', $order->id)
        ->assertSee(SHOP_URL);
});

test('a paid order is not shown for payment', function () {
    $order = TreeOrder::factory()->for($this->user)->paid(TreePaymentMethod::Cheque)->withLine('lutins', 1, 2700)->create();

    Livewire::test(OrderForm::class)
        ->call('pay', $order->id)
        ->assertSet('shopOrderId', null);
});

test('a family cannot open the shop for the order of another family', function () {
    $order = TreeOrder::factory()->withLine('lutins', 1, 2700)->create();

    Livewire::test(OrderForm::class)->call('pay', $order->id)->assertForbidden();
});

test('a pending order can still be paid in the shop after the deadline', function () {
    $order = TreeOrder::factory()->for($this->user)->withLine('lutins', 1, 2700)->create();
    $this->travelTo('2026-11-30 10:00:00');

    Livewire::test(OrderForm::class)
        ->assertSee(__('trees.closed'))
        ->assertSee(__('trees.closed_pay_pending'))
        ->assertSee(__('trees.mine.pay'))
        ->assertDontSee(__('trees.mine.cancel'))
        ->call('pay', $order->id)
        ->assertSet('shopOrderId', $order->id);
});

test('the summary mail links to the shop', function () {
    $order = TreeOrder::factory()->for($this->user)->withLine('lutins', 1, 2700)->create();

    (new TreeOrderPlaced($order))
        ->assertSeeInHtml(SHOP_URL)
        ->assertSeeInHtml(__('trees.mail.placed.shop_action'));
});

test('the summary mail of a guest order does not link to the shop', function () {
    $order = TreeOrder::factory()->guest()->withLine('lutins', 1, 2700)->create();

    (new TreeOrderPlaced($order))->assertDontSeeInHtml(SHOP_URL);
});

describe('shop displayed in an iframe', function () {
    beforeEach(function () {
        config(['trees.helloasso.shop_display' => 'iframe']);
    });

    test('ordering online opens the payment page of the order', function () {
        Livewire::test(OrderForm::class)
            ->set('quantities.lutins', 1)
            ->call('orderAndPay')
            ->assertRedirect(route('trees.shop-payment', TreeOrder::query()->sole()));
    });

    test('a pending order opens its payment page again', function () {
        $order = TreeOrder::factory()->for($this->user)->withLine('lutins', 1, 2700)->create();

        Livewire::test(OrderForm::class)
            ->call('pay', $order->id)
            ->assertRedirect(route('trees.shop-payment', $order));
    });

    test('the payment page shows the order and the shop widget', function () {
        $order = TreeOrder::factory()->for($this->user)->withLine('lutins', 1, 2700)->create(['customer_name' => 'Camille Martin']);

        $this->get(route('trees.shop-payment', $order))
            ->assertOk()
            ->assertSee($order->number)
            ->assertSee(__('trees.shop.pay_as', ['name' => 'Camille Martin']))
            ->assertSee('src="'.SHOP_URL.'/widget"', false);
    });

    test('the payment page belongs to the family of the order', function () {
        $order = TreeOrder::factory()->withLine('lutins', 1, 2700)->create();

        $this->get(route('trees.shop-payment', $order))->assertForbidden();
    });

    test('a paid order has no payment page', function () {
        $order = TreeOrder::factory()->for($this->user)->paid()->withLine('lutins', 1, 2700)->create();

        $this->get(route('trees.shop-payment', $order))->assertRedirect(route('trees.index'));
    });

    test('the payment page stays available after the deadline', function () {
        $order = TreeOrder::factory()->for($this->user)->withLine('lutins', 1, 2700)->create();
        $this->travelTo('2026-11-30 10:00:00');

        $this->get(route('trees.shop-payment', $order))->assertOk();
    });
});

test('there is no payment page when the shop is shown as a link', function () {
    $order = TreeOrder::factory()->for($this->user)->withLine('lutins', 1, 2700)->create();

    $this->get(route('trees.shop-payment', $order))->assertRedirect(route('trees.index'));
});

describe('shop offered alongside the API', function () {
    beforeEach(function () {
        config([
            'trees.helloasso.client_id' => 'id',
            'trees.helloasso.client_secret' => 'secret',
            'trees.helloasso.organization_slug' => 'ecole',
            'trees.helloasso.shop_display' => 'iframe',
            'trees.helloasso.shop_with_api' => true,
        ]);
    });

    test('both online payments are offered', function () {
        $order = TreeOrder::factory()->for($this->user)->withLine('lutins', 1, 2700)->create();

        Livewire::test(OrderForm::class)
            ->assertSee(__('trees.form.pay_online'))
            ->assertSee(__('trees.form.pay_in_shop'))
            ->assertSee(__('trees.mine.pay_in_shop'));

        expect(app(HelloAssoShop::class)->url())->toBe(SHOP_URL);
        $this->get(route('trees.shop-payment', $order))->assertOk();
    });

    test('the shop button records the order and opens its payment page', function () {
        Livewire::test(OrderForm::class)
            ->set('quantities.lutins', 1)
            ->call('orderAndPayInShop')
            ->assertRedirect(route('trees.shop-payment', TreeOrder::query()->sole()));
    });

    test('the API button still goes to the HelloAsso checkout', function () {
        Http::fake([
            '*/oauth2/token' => Http::response(['access_token' => 'token', 'expires_in' => 1800]),
            '*/checkout-intents' => Http::response(['id' => 654, 'redirectUrl' => 'https://pay.example/654']),
        ]);

        Livewire::test(OrderForm::class)
            ->set('quantities.lutins', 1)
            ->call('orderAndPay')
            ->assertRedirect('https://pay.example/654');
    });

    test('a pending order can be paid in the shop', function () {
        $order = TreeOrder::factory()->for($this->user)->withLine('lutins', 1, 2700)->create();

        Livewire::test(OrderForm::class)
            ->call('payInShop', $order->id)
            ->assertRedirect(route('trees.shop-payment', $order));
    });

    test('the summary mail keeps the API payment only', function () {
        $order = TreeOrder::factory()->for($this->user)->withLine('lutins', 1, 2700)->create();

        (new TreeOrderPlaced($order))->assertDontSeeInHtml(SHOP_URL);
    });
});

test('with the API and without the comparison setting, the shop is not offered', function () {
    config(['trees.helloasso.client_id' => 'id', 'trees.helloasso.client_secret' => 'secret', 'trees.helloasso.organization_slug' => 'ecole']);

    Livewire::test(OrderForm::class)
        ->assertSee(__('trees.form.pay_online'))
        ->assertDontSee(__('trees.form.pay_in_shop'))
        ->set('quantities.lutins', 1)
        ->call('orderAndPayInShop');

    expect(TreeOrder::count())->toBe(0);
});
