<table id="branch-table" class="table table-bordered table-striped">
  <thead class="thead-dark">
    <tr>
      <th>Branch Name</th>
      <th>Location</th>
      <th>Status</th>
      
      <th>Action</th>
    </tr>
  </thead>
  <tbody>
    <?php if ($result && mysqli_num_rows($result) > 0): ?>
      <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <tr>
          <td><?= htmlspecialchars($row['name']) ?></td>
          <td><?= htmlspecialchars($row['location']) ?></td>
         <td>
    <?php if ($row['status'] === 'Active'): ?>
        <span style="background-color: #d4edda; color: #155724; padding: 3px 6px; border-radius: 4px;">
            <?= htmlspecialchars($row['status']) ?>
        </span>
    <?php elseif ($row['status'] === 'Inactive'): ?>
        <span style="background-color: #f8d7da; color: #721c24; padding: 3px 6px; border-radius: 4px;">
            <?= htmlspecialchars($row['status']) ?>
        </span>
    <?php else: ?>
        <?= htmlspecialchars($row['status']) ?>
    <?php endif; ?>
</td>

         
          <td>
            <a href='update_branch.php?branch_id=<?= $row['branch_id'] ?>' class='btn btn-primary btn-sm'>Update</a>
            <a href="#" 
   class="btn btn-danger btn-sm delete-branch" 
   data-id="<?= $row['branch_id'] ?>">
   Delete
</a>

          </td>
        </tr>
      <?php endwhile; ?>
    <?php else: ?>
      <tr><td colspan="8">No branches found.</td></tr>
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
      $("#branch-table").DataTable({
        "responsive": true,
        "lengthChange": false,
        "autoWidth": false,
        "buttons": ["csv", "excel", "pdf", "print", "colvis"]
      }).buttons().container().appendTo('#branch-table_wrapper .col-md-6:eq(0)');
    });


    document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll('.delete-branch').forEach(button => {
        button.addEventListener('click', function (e) {
            e.preventDefault();

            const branchId = this.getAttribute('data-id');

            Swal.fire({
                title: 'Are you sure?',
                text: "This branch will be permanently deleted.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = "delete_branch.php?branch_id=" + branchId;
                }
            });
        });
    });
});
  </script>