<table id="user-table" class="table table-bordered table-striped">
  <thead class="thead-dark">
    <tr>
      <th>Username</th>
      <th>Full Name</th>
      <th>Status</th>
      <th>Address</th>
      <th>User Type</th>
     <th>Branch </th>
      <th>Action</th>
    </tr>
  </thead>
  <tbody>
    <?php if ($result && mysqli_num_rows($result) > 0): ?>
      <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <tr>
          <td><?= htmlspecialchars($row['username']) ?></td>
          <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
         <td>
  <span class="badge <?= $row['status'] === 'active' ? 'bg-success' : 'bg-danger' ?>">
    <?= htmlspecialchars(ucfirst($row['status'])) ?>
  </span>
</td>

          <td><?= htmlspecialchars($row['address']) ?></td>
         <td>
  <span class="badge 
    <?php 
      if ($row['user_type'] === 'owner') echo 'bg-primary';
      elseif ($row['user_type'] === 'admin') echo 'bg-warning text-dark';
      elseif ($row['user_type'] === 'employee') echo 'bg-info text-dark';
      else echo 'bg-secondary';
    ?>">
    <?= htmlspecialchars($row['user_type'] === 'owner' ? 'Admin' : ucfirst($row['user_type'])) ?>
  </span>
</td>

   <td>
            <?= $row['branch_name'] ? htmlspecialchars($row['branch_name']) : '<span class="text-muted">N/A</span>' ?>
          </td>
          
          <td>
            <a href='update_user.php?user_id=<?= $row['user_id'] ?>' class='btn btn-primary btn-sm'>Update</a>
           <a href="delete_user.php?user_id=<?= $row['user_id'] ?>" 
   class="btn btn-danger btn-sm delete-user-btn"
   data-id="<?= $row['user_id'] ?>">
   Delete
</a>

          </td>
        </tr>
      <?php endwhile; ?>
    <?php else: ?>
      <tr><td colspan="10" class="text-center">No users found.</td></tr>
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
      $("#user-table").DataTable({
        "responsive": true,
        "lengthChange": false,
        "autoWidth": false,
        "buttons": ["csv", "excel", "pdf", "print", "colvis"]
      }).buttons().container().appendTo('#user-table_wrapper .col-md-6:eq(0)');
    });

document.querySelectorAll('.delete-user-btn').forEach(button => {
    button.addEventListener('click', function(e) {
        e.preventDefault(); // Prevent default link action
        const userId = this.dataset.id;
        const href = this.getAttribute('href');

        Swal.fire({
            title: 'Are you sure?',
            text: "This action cannot be undone!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                // Redirect to delete page
                window.location.href = href;
            }
        });
    });
});


  </script>