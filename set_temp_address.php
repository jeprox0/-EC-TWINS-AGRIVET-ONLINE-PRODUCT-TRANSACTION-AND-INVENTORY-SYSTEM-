<?php
session_start();

if (!isset($_SESSION['customer_id'])) {
    header("Location: cart.php");
    exit();
}

if (isset($_POST['address_id'])) {
    $_SESSION['selected_address_id'] = $_POST['address_id'];
}

header("Location: cart.php");
exit();
