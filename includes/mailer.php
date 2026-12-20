<?php
require_once __DIR__ . '/checkout_config.php';

/** Order confirmation email (FR-RM-09). Uses PHP mail(); if the host has no mail server
 *  (e.g. XAMPP) the email is written to logs/mail.log so it can still be shown in the demo.
 *  To use a real service later, replace the mail() call with PHPMailer/SMTP and declare it in SRS 6.2. */
function send_order_email(array $order): bool {
    $to = $order['email'];
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return false;      // also blocks header injection via address

    $drinks = array_sum(array_column($order['items'], 'quantity'));
    $subject = 'Your LEAFORA order ' . $order['order_number'] . ' is confirmed';   // server-generated only
    $body  = "Hi " . preg_replace('/[\r\n]+/', ' ', $order['full_name']) . ",\n\n";
    $body .= "Thank you for your order. Your drinks will be ready for collection at our outlet in "
           . "The Summer Shopping Mall, Kota Samarahan.\n\n";
    foreach ($order['items'] as $i) {
        $body .= sprintf("- %d x %s (%s, %s, %s)  RM %0.2f\n", $i['quantity'], $i['beverage_name'],
                         $i['size_name'], $i['sugar_level'], $i['ice_level'], $i['subtotal']);
    }
    $body .= sprintf("\nItems: %d drink(s)\nTotal: RM %0.2f\n\nSip into Calmness.\nLEAFORA Team\n",
                     $drinks, $order['total_amount']);

    $headers = "From: LEAFORA <" . MAIL_FROM . ">\r\nContent-Type: text/plain; charset=UTF-8\r\n";
    $sent = @mail($to, $subject, $body, $headers);
    if (!$sent) {
        @file_put_contents(LOG_DIR . '/mail.log',
            "[" . date('c') . "] TO: $to\nSUBJECT: $subject\n$body\n----\n", FILE_APPEND | LOCK_EX);
    }
    return $sent;
}
