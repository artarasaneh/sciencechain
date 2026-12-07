<?php

/**
 * Shop e-mail copy — English (2026-11-27).
 *
 * Mirrors `../fa/mail.php` key for key; a test asserts both files stay in sync.
 */

return [

    // shared
    'greeting'    => 'Hello :name,',
    'customer'    => 'valued customer',
    'auto_footer' => 'This e-mail was sent automatically.',
    // legacy key, no longer used by core views (unit label comes from Currency::label()); kept for site overrides
    'currency'    => 'IRR',
    'currency_irt' => 'Toman',
    'currency_irr' => 'Rial',

    'placed' => [
        'subject'    => 'Your order is placed — :number',
        'heading'    => '✅ Your order is placed',
        'intro'      => 'Your order has been placed successfully and is being processed.',
        'number'     => 'Order number',
        'items'      => 'Items',
        'items_unit' => ':count item(s)',
        'total'      => 'Total',
        'date'       => 'Placed on',
        'note'       => 'We will e-mail you the tracking code as soon as the order ships.',
    ],

    'shipped' => [
        'subject'  => 'Order :number has shipped',
        'heading'  => '🚚 Your order has shipped',
        'intro'    => 'Order :number has left our warehouse.',
        'tracking' => 'Tracking code',
        'eta'      => 'Delivery usually takes 2–5 working days.',
    ],

    'status' => [
        'subject' => 'Order :number status: :status',
        'heading' => 'Order status update',
        'intro'   => 'The status of order :number has changed:',
    ],

    'payment_ok' => [
        'subject'  => 'Your payment went through',
        'heading'  => '✅ Payment successful',
        'subtitle' => 'Your payment has been recorded',
        'intro'    => 'Your payment was successful. Transaction details:',
        'ref'      => 'Reference',
        'amount'   => 'Amount',
        'gateway'  => 'Gateway',
        'time'     => 'Time',
    ],

    'payment_failed' => [
        'subject' => 'Payment failed',
        'heading' => '❌ Payment failed',
        'intro'   => 'Unfortunately your payment did not go through.',
        'note'    => 'Nothing was charged to your account. You can try again.',
        'retry'   => 'Try again',
    ],
    'statuses' => [
        'pending'          => 'Awaiting payment',
        'processing'       => 'Processing',
        'shipped'          => 'Shipped',
        'delivered'        => 'Delivered',
        'completed'        => 'Completed',
        'cancelled'        => 'Cancelled',
        'refund_requested' => 'Refund requested',
        'refunded'         => 'Refunded',
    ],

];
