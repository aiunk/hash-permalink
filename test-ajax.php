<?php
$_POST['action'] = 'hashpe_pro_batch_convert';
$_POST['nonce'] = 'dummy'; // This will fail check_ajax_referer, but we should see wp_die output
$_POST['offset'] = 0;
// We can test by bypassing nonce check for a moment just to see if the rest of the flow throws errors
