<?php

namespace Webkul\Esewa\Payment;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Webkul\Payment\Payment\Payment;

class Esewa extends Payment
{
    /**
     * Payment method code.
     *
     * @var string
     */
    protected $code = 'esewa';

    /**
     * Currencies supported by eSewa.
     *
     * @var array
     */
    protected $supportedCurrencies = ['NPR'];

    /**
     * Fields whose values are signed and verified by eSewa.
     *
     * @var string
     */
    protected $signedFieldNames = 'total_amount,transaction_uuid,product_code';

    /**
     * Get the redirect url.
     *
     * @return string
     */
    public function getRedirectUrl()
    {
        return route('esewa.redirect');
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
        return $this->getConfigData('title') ?: trans('esewa::app.title');
    }

    /**
     * Get payment method description.
     *
     * @return string
     */
    public function getDescription()
    {
        return $this->getConfigData('description') ?: trans('esewa::app.description');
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
     * Active merchant (product) code based on the current mode.
     *
     * @return string|null
     */
    public function getMerchantCode()
    {
        return $this->isSandbox()
            ? $this->getConfigData('test_merchant_code')
            : $this->getConfigData('merchant_code');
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
     * eSewa ePay v2 form endpoint.
     *
     * @return string
     */
    public function getFormUrl()
    {
        return $this->isSandbox()
            ? 'https://rc-epay.esewa.com.np/api/epay/main/v2/form'
            : 'https://epay.esewa.com.np/api/epay/main/v2/form';
    }

    /**
     * eSewa transaction status check endpoint.
     *
     * @return string
     */
    public function getStatusUrl()
    {
        return $this->isSandbox()
            ? 'https://rc.esewa.com.np/api/epay/transaction/status/'
            : 'https://esewa.com.np/api/epay/transaction/status/';
    }

    /**
     * Whether the required credentials are present.
     *
     * @return bool
     */
    public function hasValidCredentials()
    {
        return ! empty($this->getMerchantCode()) && ! empty($this->getSecretKey());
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
     * Format an amount the way eSewa expects (plain decimal, no thousand separators).
     *
     * @param  float|int|string  $amount
     * @return string
     */
    public function formatAmount($amount)
    {
        $amount = round((float) $amount, 2);

        return rtrim(rtrim(number_format($amount, 2, '.', ''), '0'), '.');
    }

    /**
     * Generate the base64 encoded HMAC-SHA256 signature for a message.
     *
     * @param  string  $message
     * @return string
     */
    public function generateSignature($message)
    {
        return base64_encode(hash_hmac('sha256', $message, (string) $this->getSecretKey(), true));
    }

    /**
     * Build the form fields posted to eSewa to start a payment.
     *
     * @return array
     */
    public function getFormFields()
    {
        $cart = $this->getCart();

        $total = $this->formatAmount($cart->base_grand_total);

        $transactionUuid = $cart->id.'-'.time();

        /**
         * Persist the uuid so it can be cross-checked on return.
         */
        session(['esewa_transaction_uuid' => $transactionUuid]);

        $message = 'total_amount='.$total
            .',transaction_uuid='.$transactionUuid
            .',product_code='.$this->getMerchantCode();

        return [
            'amount'                 => $total,
            'tax_amount'             => '0',
            'total_amount'           => $total,
            'transaction_uuid'       => $transactionUuid,
            'product_code'           => $this->getMerchantCode(),
            'product_service_charge' => '0',
            'product_delivery_charge' => '0',
            'success_url'            => route('esewa.success'),
            'failure_url'            => route('esewa.failure'),
            'signed_field_names'     => $this->signedFieldNames,
            'signature'              => $this->generateSignature($message),
        ];
    }

    /**
     * Verify the signed response payload returned by eSewa on success.
     *
     * @param  array|null  $data
     * @return bool
     */
    public function verifyResponse($data)
    {
        if (empty($data) || ! is_array($data)) {
            return false;
        }

        if (($data['status'] ?? null) !== 'COMPLETE') {
            return false;
        }

        if (empty($data['signature']) || empty($data['signed_field_names'])) {
            return false;
        }

        /**
         * Rebuild the signed message exactly as eSewa did.
         */
        $parts = [];

        foreach (explode(',', $data['signed_field_names']) as $field) {
            $field = trim($field);

            $parts[] = $field.'='.($data[$field] ?? '');
        }

        $expectedSignature = $this->generateSignature(implode(',', $parts));

        if (! hash_equals($expectedSignature, $data['signature'])) {
            return false;
        }

        /**
         * Final server-to-server confirmation against eSewa.
         */
        return $this->verifyStatus(
            $data['transaction_uuid'] ?? '',
            $data['total_amount'] ?? ''
        );
    }

    /**
     * Server-to-server transaction status confirmation.
     *
     * @param  string  $transactionUuid
     * @param  string  $totalAmount
     * @return bool
     */
    public function verifyStatus($transactionUuid, $totalAmount)
    {
        if (empty($transactionUuid)) {
            return false;
        }

        try {
            $response = Http::acceptJson()->get($this->getStatusUrl(), [
                'product_code'     => $this->getMerchantCode(),
                'total_amount'     => $totalAmount,
                'transaction_uuid' => $transactionUuid,
            ]);

            return ($response->json('status') === 'COMPLETE');
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }
}
