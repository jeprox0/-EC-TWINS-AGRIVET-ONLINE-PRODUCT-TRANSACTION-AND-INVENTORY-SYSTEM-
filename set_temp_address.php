<?php
session_start();
include_once "connect.php";

if(!isset($_POST['address_id'])) exit(json_encode(['success'=>false]));

$address_id = intval($_POST['address_id']);
$customer_id = $_SESSION['customer_id'];

// Fetch address
$stmt = $conn->prepare("SELECT ca.*, c.first_name, c.last_name 
FROM customer_address ca 
JOIN customers c ON ca.customer_id=c.customer_id 
WHERE ca.customer_id=? AND ca.address_id=? LIMIT 1");
$stmt->bind_param("ii", $customer_id, $address_id);
$stmt->execute();
$addr = $stmt->get_result()->fetch_assoc();

if($addr){
    $_SESSION['temp_address'] = $addr; // store temporary address

    // prepare html to update div
    $html = "
    <p class='text-gray-900 font-bold text-[18px]'>{$addr['first_name']} {$addr['last_name']}</p>
    <p class='text-gray-700 text-[16px]'>{$addr['address_line1']}, {$addr['city']}, {$addr['province']}</p>
    <p class='text-gray-700 text-[16px]'>{$addr['postal_code']}</p>
    <p class='text-gray-500 text-[15px] mt-1'>📞 {$addr['phone_number']}</p>
    ";

    echo json_encode(['success'=>true,'html'=>$html]);
} else {
    echo json_encode(['success'=>false]);
}
