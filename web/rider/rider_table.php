<table id="rider-table" class="table table-bordered table-striped align-middle">
  <thead class="thead-dark">
    <tr>

      <th>First Name</th>
      <th>Last Name</th>
      <th>Phone</th>
      <th>Branch</th>
      <th>Status</th>
      <th>Action</th>
    </tr>
  </thead>
  <tbody>
    <?php if ($result && mysqli_num_rows($result) > 0): ?>
      <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <tr>
         
          <td><?= htmlspecialchars($row['first_name']) ?></td>
          <td><?= htmlspecialchars($row['last_name']) ?></td>
          <td><?= htmlspecialchars($row['phone']) ?></td>
          <td><?= htmlspecialchars($row['branch_name']) ?></td>
          <td>
  <?php 
    $status = $row['status'];
    $class = '';
    switch($status) {
        case 'Active':
            $class = 'badge bg-success';
            break;
        case 'Inactive':
            $class = 'badge bg-secondary';
            break;
        case 'On Delivery':
            $class = 'badge bg-info';
            break;
        case 'Unavailable':
            $class = 'badge bg-danger';
            break;
    }
  ?>
  <span class="<?= $class ?>"><?= htmlspecialchars($status) ?></span>
</td>

          <td>
            <a href='update_rider.php?rider_id=<?= $row['rider_id'] ?>' class='btn btn-primary btn-sm'>Update</a>
            <a href="#" 
   class="btn btn-danger btn-sm delete-rider" 
   data-id="<?= $row['rider_id'] ?>">
   Delete
</a>

          </td>
        </tr>
      <?php endwhile; ?>
    <?php else: ?>
      <tr><td colspan="7" class="text-center">No riders found.</td></tr>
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
    $("#rider-table").DataTable({
      "responsive": true,
      "lengthChange": false,
      "autoWidth": false,
      "buttons": ["csv", "excel", "pdf", "print", "colvis"]
    }).buttons().container().appendTo('#rider-table_wrapper .col-md-6:eq(0)');
  });

  document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll('.delete-rider').forEach(button => {
        button.addEventListener('click', function (e) {
            e.preventDefault();

            const riderId = this.getAttribute('data-id');

            Swal.fire({
                title: 'Delete Courier?',
                text: "This rider will be permanently deleted.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = "delete_rider.php?rider_id=" + riderId;
                }
            });
        });
    });
});
</script>
