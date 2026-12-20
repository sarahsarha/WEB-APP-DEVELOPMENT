<?php
// Member 4 settings. Sugar/ice lists and MAX_QTY come from Member 3's includes/cart_functions.php.
date_default_timezone_set('Asia/Kuching');
const PICKUP_LOCATION = 'LEAFORA, The Summer Shopping Mall, Kota Samarahan';
const MAIL_FROM       = 'no-reply@leafora.example';   // change to your hosting domain / SMTP sender
const LOG_DIR         = __DIR__ . '/../logs';
const PAYMENT_METHODS = ['Online Banking (Demo)', 'Credit / Debit Card (Demo)', 'DuitNow QR (Demo)'];
const MAX_NOTE_LENGTH = 200;
