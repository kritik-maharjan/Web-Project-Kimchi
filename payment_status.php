<?php
session_start();

if (isset($_SESSION['khalti_token']) && isset($_SESSION['khalti_amount'])) {
    $token = $_SESSION['khalti_token'];
    $amount = $_SESSION['khalti_amount'];
    $secret_key = "cfa32b94145940a482b199b81277e426"; // Replace with your test secret key

    $args = http_build_query(array(
        "token" => $token,
        "amount" => $amount
    ));

    $url = "https://khalti.com/api/v2/payment/verify/";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $args);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $headers = ["Authorization: Key $secret_key"];
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    $response = curl_exec($ch);
    curl_close($ch);

    $response_data = json_decode($response, true);

    if (isset($response_data['status']) && $response_data['status'] == "Completed") {
        echo "✅ Payment Successful! Transaction ID: " . $response_data['idx'];
    } else {
        echo "❌ Payment Failed! Please try again.";
    }

    // Clear session data
    unset($_SESSION['khalti_token']);
    unset($_SESSION['khalti_amount']);
} else {
    echo "No payment data found!";
}
?>
