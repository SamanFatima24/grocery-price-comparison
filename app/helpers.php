<?php

if (! function_exists('money')) {
    /** Format an amount in Pakistani Rupees: money(1250) => "Rs. 1,250" */
    function money(float|int|string|null $amount, bool $decimals = false): string
    {
        if ($amount === null || $amount === '') {
            return '—';
        }
        $amount = (float) $amount;
        $showDecimals = $decimals || floor($amount) != $amount;

        return 'Rs. '.number_format($amount, $showDecimals ? 2 : 0);
    }
}
