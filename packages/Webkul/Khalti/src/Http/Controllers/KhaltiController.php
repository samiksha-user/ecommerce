<?php

namespace Webkul\Khalti\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Webkul\Checkout\Facades\Cart;
use Webkul\Khalti\Payment\Khalti;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Transformers\OrderResource;

class KhaltiController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(
        protected Khalti $khalti,
        protected OrderRepository $orderRepository
    ) {}

    /**
     * Initiate the payment with Khalti and redirect the customer to it.
     *
     * @return RedirectResponse
     */
    public function redirect()
    {
        if (! $this->khalti->hasValidCredentials()) {
            session()->flash('error', trans('khalti::app.something-went-wrong'));

            return redirect()->route('shop.checkout.cart.index');
        }

        $cart = Cart::getCart();

        $currency = strtoupper($cart->base_currency_code ?? core()->getBaseCurrencyCode());

        if (! $this->khalti->isCurrencySupported($currency)) {
            session()->flash('error', trans('khalti::app.currency-not-supported', ['currency' => $currency]));

            return redirect()->route('shop.checkout.cart.index');
        }

        try {
            $response = $this->khalti->initiate($cart);

            return redirect()->away($response['payment_url']);
        } catch (\Throwable $e) {
            report($e);

            session()->flash('error', trans('khalti::app.something-went-wrong'));

            return redirect()->route('shop.checkout.cart.index');
        }
    }

    /**
     * Handle the customer returning from Khalti.
     *
     * @return RedirectResponse
     */
    public function paymentReturn(Request $request)
    {
        $cart = Cart::getCart();

        if (! $cart) {
            session()->flash('error', trans('khalti::app.payment-failed'));

            return redirect()->route('shop.checkout.cart.index');
        }

        /**
         * Trust the server-to-server lookup rather than the query status alone.
         */
        if (! $this->khalti->verify($request->input('pidx'))) {
            session()->flash('error', trans('khalti::app.payment-failed'));

            return redirect()->route('shop.checkout.cart.index');
        }

        $order = $this->orderRepository->create(
            (new OrderResource($cart))->jsonSerialize()
        );

        Cart::deActivateCart();

        session()->flash('order_id', $order->id);

        return redirect()->route('shop.checkout.onepage.success');
    }
}
