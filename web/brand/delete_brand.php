<?php
session_start();
include_once __DIR__ . '/../../connect.php';

if (!isset($_GET['brand_id'])) {
    header("Location: brand.php?msg=invalid_request");
    exit;
}

$brand_id = intval($_GET['brand_id']);

// 🔎 Check if brand is used in any products
$check = $conn->prepare("SELECT COUNT(*) FROM products WHERE brand_id = ?");
$check->bind_param("i", $brand_id);
$check->execute();
$check->bind_result($count);
$check->fetch();
$check->close();

if ($count > 0) {
    // ❌ Brand is still used — do not delete
    header("Location: brand.php?msg=brand_in_use&count=$count");
    exit;
}

// 🔹 Fetch the logo to delete the file later
$sql_logo = "SELECT logo FROM brands WHERE brand_id = ?";
$stmt_logo = $conn->prepare($sql_logo);
$stmt_logo->bind_param("i", $brand_id);
$stmt_logo->execute();
$result_logo = $stmt_logo->get_result();
$brand = $result_logo->fetch_assoc();
$stmt_logo->close();

if (!$brand) {
    header("Location: brand.php?msg=not_found");
    exit;
}

// 🔥 Safe delete (brand is not used)
$sql_delete = "DELETE FROM brands WHERE brand_id = ?";
$stmt_delete = $conn->prepare($sql_delete);
$stmt_delete->bind_param("i", $brand_id);

if ($stmt_delete->execute()) {
    // 🗑 Delete logo file if exists
    if (isset($brand['logo']) && $brand['logo'] !== '') {
        $logoPath = __DIR__ . '/../../' . $brand['logo'];
        if (file_exists($logoPath)) {
            unlink($logoPath);
        }
    }

    header("Location: brand.php?msg=deleted");
    exit;
} else {
    header("Location: brand.php?msg=delete_error");
    exit;
}
?>
