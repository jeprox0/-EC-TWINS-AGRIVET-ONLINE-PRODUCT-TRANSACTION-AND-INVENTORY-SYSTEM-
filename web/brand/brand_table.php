<table id="brand-table" class="table table-bordered table-striped align-middle">
  <thead class="thead-dark">
    <tr>
      <th>Brand ID</th>
      <th>Logo</th>
      <th>Name</th>
      <th>Description</th>
      <th>Action</th>
    </tr>
  </thead>
  <tbody>
    <?php if ($result && mysqli_num_rows($result) > 0): ?>
      <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <tr>
          <td><?= htmlspecialchars($row['brand_id']) ?></td>

          <!-- Brand Logo Display -->
          <td>
            <?php if (!empty($row['logo'])): ?>
  <img 
    src="../../<?= htmlspecialchars($row['logo']) ?>" 
    alt="Logo" 
    style="width: 60px; height: auto; object-fit: contain;" 
    class="img-thumbnail">
<?php else: ?>
  <span class="text-muted">No logo</span>
<?php endif; ?>

          </td>

          <td><?= htmlspecialchars($row['name']) ?></td>
          <td><?= htmlspecialchars($row['description']) ?></td>
          <td>
            <a href='update_brand.php?brand_id=<?= $row['brand_id'] ?>' class='btn btn-primary btn-sm'>Update</a>
           <a href="#" 
   class="btn btn-danger btn-sm delete-btn" 
   data-id="<?= $row['brand_id'] ?>">
   Delete
</a>

          </td>
        </tr>
      <?php endwhile; ?>
    <?php else: ?>
      <tr><td colspan="5" class="text-center">No brands found.</td></tr>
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
      $("#brand-table").DataTable({
        "responsive": true,
        "lengthChange": false,
        "autoWidth": false,
        "buttons": ["csv", "excel", "pdf", "print", "colvis"]
      }).buttons().container().appendTo('#brand-table_wrapper .col-md-6:eq(0)');
    });


document.querySelectorAll('.delete-btn').forEach(function(button) {
    button.addEventListener('click', function(e) {
        e.preventDefault(); // prevent default link

        let brandId = this.getAttribute('data-id');

        Swal.fire({
            title: 'Are you sure?',
            text: "This will permanently delete the brand!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                // Redirect to delete page
                window.location.href = 'delete_brand.php?brand_id=' + brandId;
            }
        });
    });
});


  </script>