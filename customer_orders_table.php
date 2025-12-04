<?php

$customerId = $_SESSION['customer_id'] ?? null;
if (!$customerId) {
    echo "<p>Please log in to view your orders.</p>";
    exit;
}
$statusFilter = $_GET['status'] ?? 'All';

// Real statuses used in the system
$statuses = ['To Ship', 'Shipped', 'Delivered'];

// Optional: Map real statuses to display text
$displayNames = [
    'To Ship'  => 'To Ship',
    'Shipped'  => 'To Receive', // Display "To Receive" instead of "Shipped"
    'Delivered'=> 'Delivered'
];

echo '<div class="flex gap-3 mb-6">';
echo '<a href="?status=All" class="px-4 py-2 rounded-lg text-sm font-medium ' . ($statusFilter === 'All' ? 'bg-emerald-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300') . '">All</a>';

foreach ($statuses as $status) {
    $displayText = $displayNames[$status] ?? $status;
    echo '<a href="?status=' . urlencode($status) . '" class="px-4 py-2 rounded-lg text-sm font-medium ' . ($statusFilter === $status ? 'bg-emerald-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300') . '">' . $displayText . '</a>';
}
echo '</div>';


$query = "
    SELECT 
        o.*, 
        b.name AS branch_name,
        CONCAT(r.first_name, ' ', r.last_name) AS rider_name,
        r.phone AS rider_phone,
        d.status AS delivery_status,
        d.delivered_at
    FROM orders o
    JOIN branches b ON o.branch_id = b.branch_id
    LEFT JOIN deliveries d ON o.order_id = d.order_id
    LEFT JOIN riders r ON d.rider_id = r.rider_id
    WHERE o.customer_id = ?
";


$params = [$customerId];
$types = 'i';

if ($statusFilter !== 'All') {
    $query .= " AND order_status = ?";
    $params[] = $statusFilter;
    $types .= 's';
}

$query .= " ORDER BY order_date DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0): 


    ?>
    <div class="overflow-x-auto mb-10">
     <table class="min-w-full bg-white shadow rounded-xl">

    <thead>
<tr class="bg-[#7E825B] hover:bg-[#6E744F] text-white text-left text-sm uppercase tracking-wider font-semibold shadow-sm">
    <th class="py-3 px-6">Branch</th>
    <th class="py-3 px-6">Total Amount</th>
    <th class="py-3 px-6">Date</th>
    <th class="py-3 px-6">Rider</th>
    <th class="py-3 px-6">Product</th>

    <?php if ($statusFilter !== 'Delivered'): ?>
        <th class="py-3 px-6">Action</th>
    <?php endif; ?>
</tr>
</thead>

<tbody id="ordersTable" class="text-gray-700 text-sm">
<?php while ($row = $result->fetch_assoc()): ?>
    <tr class="border-b bg-white hover:bg-gray-50 order-row">
        <td class="py-3 px-6"><?= htmlspecialchars($row['branch_name']) ?></td>
        <td class="py-3 px-6">₱<?= number_format($row['total_amount'], 2) ?></td>
        <td class="py-3 px-6"><?= date('M d, Y', strtotime($row['order_date'])) ?></td>

        <td class="py-3 px-6">
            <?php if ($row['order_status'] === 'Shipped' || $row['order_status'] === 'Delivered'): ?>
                <?php if (!empty($row['rider_name'])): ?>
                    <div>
                        <p class="font-medium text-gray-800"><?= htmlspecialchars($row['rider_name']) ?></p>
                        <p class="text-sm text-gray-500">📞 <?= htmlspecialchars($row['rider_phone']) ?></p>
                    </div>
                <?php else: ?>
                    <span class="text-gray-400 italic">Unassigned</span>
                <?php endif; ?>
            <?php else: ?>
                <span class="text-gray-400 italic">Unassigned</span>
            <?php endif; ?>
        </td>

        <td class="py-3 px-6">
            <div id="product-container-<?= $row['order_id'] ?>" class="space-y-2">
                <?php
                $orderId = $row['order_id'];
                $itemQuery = "
                    SELECT 
                        oi.quantity,
                        oi.price,
                        p.name,
                        p.image
                    FROM order_items oi
                    JOIN products p ON oi.product_id = p.product_id
                    WHERE oi.order_id = ?
                ";
                $itemStmt = $conn->prepare($itemQuery);
                $itemStmt->bind_param("i", $orderId);
                $itemStmt->execute();
                $itemsResult = $itemStmt->get_result();

                $itemIndex = 0;
                while ($item = $itemsResult->fetch_assoc()):
                    $itemIndex++;
                ?>
                    <div class="flex items-center gap-4 <?= $itemIndex > 1 ? 'hidden' : '' ?> product-item" data-order-id="<?= $orderId ?>">
                        <img src="web/product/<?= htmlspecialchars($item['image']) ?>" alt="Product Image" class="w-12 h-12 object-cover rounded-md">
                        <div>
                            <p class="font-medium text-gray-800"><?= htmlspecialchars($item['name']) ?></p>
                            <p class="text-gray-600 text-sm">₱<?= number_format($item['price'], 2) ?> × <?= $item['quantity'] ?></p>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </td>

        <?php if ($statusFilter !== 'Delivered'): ?>
        <td class="py-3 px-6 align-top space-y-2">
            <!-- Cancel Button -->
<form action="cancel_customer_order.php" method="POST" class="cancelOrderForm">
    <input type="hidden" name="order_id" value="<?= $orderId ?>">
    <?php if ($row['order_status'] === 'To Ship'): ?>
        <button type="submit" class="cancelBtn text-sm mt-1 px-3 py-1 rounded-lg font-bold text-white bg-red-600 hover:bg-red-700">
            Cancel
        </button>
    <?php elseif ($row['order_status'] === 'Cancelled'): ?>
        <button type="button" class="text-sm mt-1 px-3 py-1 rounded-lg font-medium bg-gray-400 text-white cursor-not-allowed" disabled>Cancelled</button>
    <?php else: ?>
        <button type="button" class="text-sm mt-1 px-3 py-1 rounded-lg font-medium bg-gray-300 text-gray-600 cursor-not-allowed" disabled>Cancel</button>
    <?php endif; ?>
</form>


            <?php if ($itemIndex > 1): ?>
                <button onclick="toggleProductItems(<?= $orderId ?>)" id="toggle-btn-<?= $orderId ?>" class="text-sm text-blue-600 hover:underline block">View More</button>
            <?php endif; ?>
        </td>
        <?php endif; ?>

    </tr>
<?php endwhile; ?>
</tbody>

</table>
<div class="flex justify-center mt-4 space-x-2">
    <button id="prevBtn" class="px-4 py-2 bg-gray-200 rounded disabled:opacity-50" disabled>Prev</button>
    <button id="nextBtn" class="px-4 py-2 bg-gray-200 rounded disabled:opacity-50">Next</button>
</div>

    </div>
<?php else:
    echo "<p class='text-gray-500'>No orders found for '{$statusFilter}'.</p>";
endif;
?>


<script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function toggleProductItems(orderId) {
    const items = document.querySelectorAll(`.product-item[data-order-id='${orderId}']`);
    const toggleBtn = document.getElementById(`toggle-btn-${orderId}`);
    let isCollapsed = [...items].some(item => item.classList.contains('hidden'));

    items.forEach((item, index) => {
        if (index > 0) {
            item.classList.toggle('hidden');
        }
    });

    toggleBtn.textContent = isCollapsed ? "View Less" : "View More";
}

document.addEventListener("DOMContentLoaded", function () {
    const rows = document.querySelectorAll("#ordersTable .order-row");
    const prevBtn = document.getElementById("prevBtn");
    const nextBtn = document.getElementById("nextBtn");

    const rowsPerPage = 5;
    let currentPage = 1;
    const totalPages = Math.ceil(rows.length / rowsPerPage);

    function showPage(page) {
        rows.forEach((row, index) => {
            row.style.display = (index >= (page - 1) * rowsPerPage && index < page * rowsPerPage) ? "" : "none";
        });

        prevBtn.disabled = page === 1;
        nextBtn.disabled = page === totalPages;
    }

    prevBtn.addEventListener("click", function () {
        if (currentPage > 1) {
            currentPage--;
            showPage(currentPage);
        }
    });

    nextBtn.addEventListener("click", function () {
        if (currentPage < totalPages) {
            currentPage++;
            showPage(currentPage);
        }
    });

    // Initialize
    showPage(currentPage);
});


document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.cancelOrderForm').forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault(); // Prevent default form submission

            Swal.fire({
                title: 'Are you sure?',
                text: "Do you really want to cancel this order?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, cancel it!',
                cancelButtonText: 'No, keep it'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Submit the form if confirmed
                    form.submit();
                }
            });
        });
    });
});
</script>