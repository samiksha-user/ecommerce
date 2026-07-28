<?php

namespace Webkul\Khalti\Payment;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Webkul\Payment\Payment\Payment;

class Khalti extends Payment
{
    /**
     * Payment method code.
     *
     * @var string
     */
    protected $code = 'khalti';

    /**
     * Currencies supported by Khalti.
     *
     * @var array
     */
    protected $supportedCurrencies = ['NPR'];

    /**
     * Get the redirect url.
     *
     * @return string
     */
    public function getRedirectUrl()
    {
        return route('khalti.redirect');
    }

    /**
     * The payment method is only available when properly configured.
     *
     * @return bool
     */
    public function isAvailable()
    {
        return parent::isAvailable() && $this->hasValidCredentials();
    }

    /**
     * Get payment method title.
     *
     * @return string
     */
    public function getTitle()
    {
        return $this->getConfigData('title') ?: trans('khalti::app.title');
    }

    /**
     * Get payment method description.
     *
     * @return string
     */
    public function getDescription()
    {
        return $this->getConfigData('description') ?: trans('khalti::app.description');
    }

    /**
     * Returns payment method image.
     *
     * @return string
     */
    public function getImage()
    {
        $url = $this->getConfigData('image');

        return $url ? Storage::url($url) : '';
    }

    /**
     * Is sandbox / test mode enabled.
     *
     * @return bool
     */
    public function isSandbox()
    {
        return (bool) $this->getConfigData('sandbox');
    }

    /**
     * Active secret key based on the current mode.
     *
     * @return string|null
     */
    public function getSecretKey()
    {
        return $this->isSandbox()
            ? $this->getConfigData('test_secret_key')
            : $this->getConfigData('secret_key');
    }

    /**
     * Khalti ePayment API base url.
     *
     * @return string
     */
    public function getBaseUrl()
    {
        return $this->isSandbox()
            ? 'https://dev.khalti.com/api/v2/'
            : 'https://khalti.com/api/v2/';
    }

    /**
     * Whether the required credentials are present.
     *
     * @return bool
     */
    public function hasValidCredentials()
    {
        return ! empty($this->getSecretKey());
    }

    /**
     * Supported currencies.
     *
     * @return array
     */
    public function getSupportedCurrencies()
    {
        return $this->supportedCurrencies;
    }

    /**
     * Is the given currency supported.
     *
     * @param  string  $currency
     * @return bool
     */
    public function isCurrencySupported($currency)
    {
        return in_array(strtoupper((string) $currency), $this->supportedCurrencies);
    }

    /**
     * The authenticated Khalti HTTP client.
     *
     * @return \Illuminate\Http\Client\PendingRequest
     */
    protected function client()
    {
        return Http::withHeaders([
            'Authorization' => 'Key '.$this->getSecretKey(),
        ])->acceptJson();
    }

    /**
     * Initiate a payment and return the decoded Khalti response
     * (contains `pidx` and `payment_url`).
     *
     * @param  \Webkul\Checkout\Contracts\Cart  $cart
     * @return array
     *
     * @throws \Exception
     */
    public function initiate($cart)
    {
        $billingAddress = $cart->billing_address;

        $payload = [
            'return_url'          => route('khalti.return'),
            'website_url'         => config('app.url'),
            /**
             * Khalti expects the amount in paisa (1 NPR = 100 paisa).
             */
            'amount'              => (int) round($cart->base_grand_total * 100),
            'purchase_order_id'   => (string) $cart->id,
            'purchase_order_name' => trans('khalti::app.order-name', ['id' => $cart->id]),
            'customer_info'       => [
                'name'  => $billingAddress?->name ?? '',
                'email' => $billingAddress?->email ?? '',
                'phone' => $billingAddress?->phone ?? '',
            ],
        ];

        $response = $this->client()->post($this->getBaseUrl().'epayment/initiate/', $payload);

        if (! $response->successful() || ! $response->json('pidx')) {
            throw new \Exception($response->json('detail') ?? trans('khalti::app.something-went-wrong'));
        }

        return $response->json();
    }

    /**
     * Look up a payment by its pidx to confirm completion server-to-server.
     *
     * @param  string  $pidx
     * @return bool
     */
    public function verify($pidx)
    {
        if (empty($pidx)) {
            return false;
        }

        try {
            $response = $this->client()->post($this->getBaseUrl().'epayment/lookup/', [
                'pidx' => $pidx,
            ]);

            return ($response->json('status') === 'Completed');
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }
}
