<?php
$highlightLowId = null;
$highlightExpId = null;

if (isset($_GET['highlight']) && $_GET['highlight'] === 'low') {
    $highlightLowId = isset($_GET['inventory_id']) ? intval($_GET['inventory_id']) : null;
} elseif (isset($_GET['highlight']) && $_GET['highlight'] === 'expiring') {
    $highlightExpId = isset($_GET['inventory_id']) ? intval($_GET['inventory_id']) : null;
}
?>


<style>
.low-stock {
    background-color: #ffcccc;
    color: #b30000;
    font-weight: bold;
    animation: glow 1s infinite alternate;
}

@keyframes glow {
    0% { box-shadow: 0 0 5px #ff0000; }
    100% { box-shadow: 0 0 20px #ff0000; }
}

.low-stock {
    background-color: #ffcccc !important; /* light red */
    color: #b30000;
    font-weight: bold;
    animation: glow 1s infinite alternate;
}

@keyframes glow {
    0% { box-shadow: 0 0 5px #ff0000; }
    100% { box-shadow: 0 0 20px #ff0000; }
}

.expiring-stock {
    background-color: #fff2cc; /* light yellow/orange */
    color: #b37400;
    font-weight: bold;
    animation: glow-yellow 1s infinite alternate;
}
@keyframes glow-yellow {
    0% { box-shadow: 0 0 5px #ff9900; }
    100% { box-shadow: 0 0 20px #ff9900; }
}

</style>


<table id="inventory-table" class="table table-bordered table-striped">
  <thead class="thead-dark">
    <tr>
      <th>#</th>
      <th>Branch</th>
        <th>Supplier</th>
      <th>Product</th>
      <th>Unit Type</th> <!-- ✅ sack or box -->
      <th>QTY (Units)</th>
      <th>Qty per Unit</th> <!-- ✅ kilos per sack OR pcs per box -->
      <th>Total Stock Available</th> <!-- ✅ total kg or pcs -->
      <th>Reserved(Units)</th>
      <th>Sold</th>
      <th>Stock In Date</th>
      <th>Expiration Date</th>
      <th>Action</th>
    </tr>
  </thead>
  <tbody>
    <?php if ($result && mysqli_num_rows($result) > 0): ?>
     <?php while ($row = mysqli_fetch_assoc($result)): ?>
<tr class="<?= 
    ($highlightLowId && $row['inventory_id'] == $highlightLowId) ? 'low-stock' :
    (($highlightExpId && $row['inventory_id'] == $highlightExpId) ? 'expiring-stock' : '')
?>" data-inventory-id="<?= $row['inventory_id'] ?>">



    <td><?= htmlspecialchars($row['inventory_id']) ?></td>
    <td><?= htmlspecialchars($row['branch_name']) ?></td>
    <td><?= htmlspecialchars($row['supplier_name'] ?? 'N/A') ?></td>
    <td><?= htmlspecialchars($row['product_name']) ?></td>
    <td><?= htmlspecialchars($row['unit_type']) ?></td>
    <td><?= htmlspecialchars($row['quantity']) ?></td>
    <td><?= htmlspecialchars($row['qty_per_unit']) ?> <?= $row['unit_type'] === 'sack' ? 'kg' : 'pcs' ?></td>
    <td><?= htmlspecialchars($row['total_stock']) ?> <?= $row['unit_type'] === 'sack' ? 'kg' : 'pcs' ?></td>
    <td><?= htmlspecialchars($row['quantity_reserved']) ?></td>
    <td><?= htmlspecialchars($row['quantity_sold']) ?> <?= $row['unit_type'] === 'sack' ? 'kg' : (($row['unit_type'] === 'box') ? 'pcs' : '') ?></td>
    <td><?= htmlspecialchars($row['stock_in_date']) ?></td>
    <td><?= $row['expiration_date'] ? htmlspecialchars($row['expiration_date']) : 'N/A' ?></td>
    <td>
        <a href='update_inventory.php?inventory_id=<?= $row['inventory_id'] ?>' class='btn btn-primary btn-sm'>Update</a>
        <a href="#" 
   class="btn btn-danger btn-sm delete-inventory" 
   data-id="<?= $row['inventory_id'] ?>">
   Delete
</a>

    </td>
</tr>

<?php endwhile; ?>

    <?php else: ?>
      <tr><td colspan="12" class="text-center">No inventory records found.</td></tr>
    <?php endif; ?>
  </tbody>
</table>




 <!-- REQUIRED SCRIPTS -->
<script src="<?= BASE_URL ?>plugins/jquery/jquery.min.js"></script>
<!-- Bootstrap 4 -->
<script src="<?= BASE_URL ?>plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE App -->
<script src="<?= BASE_URL ?>dist/js/adminlte.min.js"></script>
<!-- DataTables & Plugins -->
<script src="<?= BASE_URL ?>plugins/datatables/jquery.dataTables.min.js"></script>
<script src="<?= BASE_URL ?>plugins/datatables-bs4/js/dataTables.bootstrap4.min.js"></script>
<script src="<?= BASE_URL ?>plugins/datatables-responsive/js/dataTables.responsive.min.js"></script>
<script src="<?= BASE_URL ?>plugins/datatables-responsive/js/responsive.bootstrap4.min.js"></script>
<script src="<?= BASE_URL ?>plugins/datatables-buttons/js/dataTables.buttons.min.js"></script>
<script src="<?= BASE_URL ?>plugins/datatables-buttons/js/buttons.bootstrap4.min.js"></script>
<script src="<?= BASE_URL ?>plugins/jszip/jszip.min.js"></script>
<script src="<?= BASE_URL ?>plugins/pdfmake/pdfmake.min.js"></script>
<script src="<?= BASE_URL ?>plugins/pdfmake/vfs_fonts.js"></script>
<script src="<?= BASE_URL ?>plugins/datatables-buttons/js/buttons.html5.min.js"></script>
<script src="<?= BASE_URL ?>plugins/datatables-buttons/js/buttons.print.min.js"></script>
<script src="<?= BASE_URL ?>plugins/datatables-buttons/js/buttons.colVis.min.js"></script>


  <script>
    $(function () {
      $("#inventory-table").DataTable({
        "responsive": true,
        "lengthChange": false,
        "autoWidth": false,
        "buttons": ["csv", "excel", "pdf", "print", "colvis"]
      }).buttons().container().appendTo('#inventory-table_wrapper .col-md-6:eq(0)');
    });

document.addEventListener("DOMContentLoaded", function () {
    const highlightRow = document.querySelector(".low-stock");
    if (highlightRow) {
        highlightRow.scrollIntoView({ behavior: "smooth", block: "center" });
    }
});

document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll('.delete-inventory').forEach(button => {
        button.addEventListener('click', function (e) {
            e.preventDefault();

            const inventoryId = this.getAttribute('data-id');

            Swal.fire({
                title: 'Delete Inventory?',
                text: "This inventory entry will be permanently deleted.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = "delete_inventory.php?inventory_id=" + inventoryId;
                }
            });
        });
    });
});

document.addEventListener("DOMContentLoaded", function () {
    let row = null;

    // Try low-stock highlight first
    const lowStockRow = document.querySelector(".low-stock");
    if (lowStockRow) {
        row = lowStockRow;
    }

    // If no low-stock, try expiring highlight
    const expRow = document.querySelector(".table-warning");
    if (!row && expRow) {
        row = expRow;
    }

    if (row) {
        row.scrollIntoView({ behavior: "smooth", block: "center" });
    }
});
  </script>