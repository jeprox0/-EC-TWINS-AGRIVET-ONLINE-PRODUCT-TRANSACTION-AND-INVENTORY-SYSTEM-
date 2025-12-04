<?php
include_once __DIR__ . '/../../connect.php';
session_start();

if (!isset($_GET['transfer_id'], $_GET['action'])) {
    die("Invalid request.");
}

$transfer_id = intval($_GET['transfer_id']);
$action = $_GET['action'];
$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) {
    die("You must be logged in to perform this action.");
}

$conn->begin_transaction();

try {
    // 🔍 Fetch transfer details
    $stmt = $conn->prepare("
        SELECT from_inventory_id, to_inventory_id, quantity, status
        FROM transfers
        WHERE transfer_id = ?
        FOR UPDATE
    ");
    $stmt->bind_param("i", $transfer_id);
    $stmt->execute();
    $transfer = $stmt->get_result()->fetch_assoc();

    if (!$transfer) {
        throw new Exception("Transfer not found.");
    }

    $from_inventory_id = intval($transfer['from_inventory_id']);
    $to_inventory_id   = intval($transfer['to_inventory_id']);
    $quantity          = intval($transfer['quantity']);
    $current_status    = $transfer['status'];

    switch ($action) {
        // ✅ Accept transfer → Deduct from source
        case 'accept':
            if ($current_status !== 'Pending') {
                throw new Exception("This transfer is not pending.");
            }

            // Check available stock
            $checkInv = $conn->prepare("SELECT quantity FROM inventory WHERE inventory_id = ?");
            $checkInv->bind_param("i", $from_inventory_id);
            $checkInv->execute();
            $invRow = $checkInv->get_result()->fetch_assoc();

            if (!$invRow) {
                throw new Exception("Source inventory not found.");
            }

            if ($invRow['quantity'] < $quantity) {
                throw new Exception("Not enough stock in source inventory.");
            }

            // Deduct stock from source
            $updateInv = $conn->prepare("
                UPDATE inventory
                SET quantity = quantity - ?, updated_at = NOW(), updated_by = ?
                WHERE inventory_id = ?
            ");
            $updateInv->bind_param("iii", $quantity, $user_id, $from_inventory_id);
            $updateInv->execute();

            // Update status → In-Transit
            $updateTransfer = $conn->prepare("
                UPDATE transfers
                SET status = 'In-Transit', approved_by = ?, approved_at = NOW()
                WHERE transfer_id = ?
            ");
            $updateTransfer->bind_param("ii", $user_id, $transfer_id);
            $updateTransfer->execute();

            $message = "Transfer accepted successfully and marked as In-Transit.";
            break;

        // ❌ Reject transfer
        case 'reject':
            if ($current_status !== 'Pending') {
                throw new Exception("Only pending transfers can be rejected.");
            }

            $updateTransfer = $conn->prepare("
                UPDATE transfers
                SET status = 'Rejected', approved_by = ?, approved_at = NOW()
                WHERE transfer_id = ?
            ");
            $updateTransfer->bind_param("ii", $user_id, $transfer_id);
            $updateTransfer->execute();

            $message = "Transfer rejected successfully.";
            break;

        // ✅ Complete transfer → Add to destination inventory
        case 'complete':
            if ($current_status !== 'In-Transit') {
                throw new Exception("Only in-transit transfers can be completed.");
            }

            // Add stock to destination
            $updateDest = $conn->prepare("
                UPDATE inventory
                SET quantity = quantity + ?, updated_at = NOW(), updated_by = ?
                WHERE inventory_id = ?
            ");
            $updateDest->bind_param("iii", $quantity, $user_id, $to_inventory_id);
            $updateDest->execute();

            // Update transfer status → Completed
            $updateTransfer = $conn->prepare("
                UPDATE transfers
                SET status = 'Completed', approved_by = ?, approved_at = NOW()
                WHERE transfer_id = ?
            ");
            $updateTransfer->bind_param("ii", $user_id, $transfer_id);
            $updateTransfer->execute();

            $message = "Transfer completed successfully.";
            break;

        // 🚫 Cancel transfer → Restore quantity to source
        case 'cancel':
            if ($current_status !== 'In-Transit') {
                throw new Exception("Only in-transit transfers can be cancelled.");
            }

            // ✅ Restore quantity to source inventory
            $restoreInv = $conn->prepare("
                UPDATE inventory
                SET quantity = quantity + ?, updated_at = NOW(), updated_by = ?
                WHERE inventory_id = ?
            ");
            $restoreInv->bind_param("iii", $quantity, $user_id, $from_inventory_id);
            $restoreInv->execute();

            // Update transfer status → Cancelled
            $updateTransfer = $conn->prepare("
                UPDATE transfers
                SET status = 'Cancelled', approved_by = ?, approved_at = NOW()
                WHERE transfer_id = ?
            ");
            $updateTransfer->bind_param("ii", $user_id, $transfer_id);
            $updateTransfer->execute();

            $message = "Transfer cancelled successfully and stock restored to source inventory.";
            break;

        default:
            throw new Exception("Invalid action.");
    }

    // ✅ Commit all changes
    $conn->commit();

    $_SESSION['flash']['success'] = $message;
header("Location: transfers.php");
exit();


} catch (Exception $e) {
    $conn->rollback();
    echo "<script>
        alert('Error: " . addslashes($e->getMessage()) . "');
        window.location.href = 'transfers.php';
    </script>";
    exit();
}
