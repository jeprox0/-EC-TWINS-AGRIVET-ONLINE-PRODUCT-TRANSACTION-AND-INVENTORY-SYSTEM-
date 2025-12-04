<table id="supplier_table" class="table table-bordered table-striped">
  <thead class="thead-dark">
    <tr>
      <th>Supplier Name</th>
      <th>Contact Person</th>
      <th>Email</th>
      <th>Phone</th>
      <th>Address</th>
      <th>Status</th>
      <th>Action</th>
    </tr>
  </thead>
  <tbody>
    <?php if ($result && mysqli_num_rows($result) > 0): ?>
      <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <tr>
          <td><?= htmlspecialchars($row['supplier_name']) ?></td>
          <td><?= htmlspecialchars($row['contact_person']) ?></td>
          <td><?= htmlspecialchars($row['email']) ?></td>
          <td><?= htmlspecialchars($row['phone_number']) ?></td>
          <td><?= htmlspecialchars($row['address']) ?></td>
          <td>
            <span class="badge <?= $row['status'] === 'active' ? 'bg-success' : 'bg-danger' ?>">
              <?= htmlspecialchars(ucfirst($row['status'])) ?>
            </span>
          </td>
          <td>
           <a href="update_supplier.php?supplier_id=<?= $row['supplier_id'] ?>" 
   class="btn btn-primary btn-sm">
  Update
</a>

          <a href="#" 
   class="btn btn-danger btn-sm delete-supplier" 
   data-id="<?= $row['supplier_id'] ?>">
   Delete
</a>

          </td>
        </tr>
         <?php endwhile; ?>
    <?php else: ?>
      <tr><td colspan="7" class="text-center">No suppliers found.</td></tr>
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
    $("#supplier-table").DataTable({
      "responsive": true,
      "lengthChange": false,
      "autoWidth": false,
      "buttons": ["csv", "excel", "pdf", "print", "colvis"]
    }).buttons().container().appendTo('#supplier-table_wrapper .col-md-6:eq(0)');
  });

  document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll('.delete-supplier').forEach(button => {
        button.addEventListener('click', function (e) {
            e.preventDefault();

            const supplierId = this.getAttribute('data-id');

            Swal.fire({
                title: 'Delete Supplier?',
                text: "This supplier will be permanently deleted.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = "delete_supplier.php?supplier_id=" + supplierId;
                }
            });
        });
    });
});
</script>