<?php

namespace Webkul\Esewa\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Webkul\Checkout\Facades\Cart;
use Webkul\Esewa\Payment\Esewa;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Transformers\OrderResource;

class EsewaController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(
        protected Esewa $esewa,
        protected OrderRepository $orderRepository
    ) {}

    /**
     * Render the auto-submitting form that redirects to eSewa.
     *
     * @return RedirectResponse|View
     */
    public function redirect()
    {
        if (! $this->esewa->hasValidCredentials()) {
            session()->flash('error', trans('esewa::app.something-went-wrong'));

            return redirect()->route('shop.checkout.cart.index');
        }

        $cart = Cart::getCart();

        $currency = strtoupper($cart->base_currency_code ?? core()->getBaseCurrencyCode());

        if (! $this->esewa->isCurrencySupported($currency)) {
            session()->flash('error', trans('esewa::app.currency-not-supported', ['currency' => $currency]));

            return redirect()->route('shop.checkout.cart.index');
        }

        return view('esewa::esewa-redirect');
    }

    /**
     * Handle the customer returning from a successful eSewa payment.
     *
     * @return RedirectResponse
     */
    public function success(Request $request)
    {
        $cart = Cart::getCart();

        if (! $cart) {
            session()->flash('error', trans('esewa::app.payment-failed'));

            return redirect()->route('shop.checkout.cart.index');
        }

        $data = $request->input('data');

        $decoded = $data ? json_decode(base64_decode($data), true) : null;

        if (! $this->esewa->verifyResponse($decoded)) {
            session()->flash('error', trans('esewa::app.payment-failed'));

            return redirect()->route('shop.checkout.cart.index');
        }

        $order = $this->orderRepository->create(
            (new OrderResource($cart))->jsonSerialize()
        );

        Cart::deActivateCart();

        session()->flash('order_id', $order->id);

        return redirect()->route('shop.checkout.onepage.success');
    }

    /**
     * Handle a cancelled / failed eSewa payment.
     *
     * @return RedirectResponse
     */
    public function failure()
    {
        session()->flash('error', trans('esewa::app.payment-cancelled'));

        return redirect()->route('shop.checkout.cart.index');
    }
}
