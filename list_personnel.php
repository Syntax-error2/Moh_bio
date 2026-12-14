<!DOCTYPE html>
<html>

  <?php
  
   include('session.php');
   
   include('header.php');
   
   ?>


  <body>
  
  <?php include('menu_sidebar.php'); ?>
  

    <div class="page hr-directory">

 
    <?php include('navbar_header.php'); ?>

    <?php $dept = isset($_GET['dept']) && is_string($_GET['dept']) && ctype_digit($_GET['dept']) ? $_GET['dept'] : 'All'; ?>
    
    
    <!-- Breadcrumb-->
      <div class="breadcrumb-holder">
        <div class="container-fluid">
          <ul class="breadcrumb">
            <li style="color: blue"><strong style="margin-right: 4px;"><?php echo $schoolName; ?> | </strong></li>
            <li class="breadcrumb-item"><a href="home.php">Home</a></li>
            <?php
            if ($dept !== 'All') {
                // Fetch specific department name using prepared statement
                try {
                    $do_id_name_query = $conn->prepare("SELECT dept_office_name FROM dept_offices WHERE do_id = :do_id");
                $do_id_name_query->execute([':do_id' => $dept]);
                    $don_row = $do_id_name_query->fetch();
                    
                    if ($don_row) {
                        $dept_name = htmlspecialchars($don_row['dept_office_name']);
                    } else {
                        $dept_name = 'Unknown Department';
                    }
                } catch (PDOException $e) {
                    error_log("Error fetching department name: " . $e->getMessage());
                    $dept_name = 'Department';
                }
            } else {
                $dept_name = 'All Departments';
            }
            ?>
            <li class="breadcrumb-item active">List of Personnel - <?php echo $dept_name; ?></li>
          </ul>
        </div>
      </div>



      <section class="mt-30px mb-30px">
        <div class="container-fluid">
          <div class="row page-title-block align-items-center">
            <div class="col-lg-8 col-md-8">
              <h2>Personnel directory</h2>
            </div>
            <div class="col-lg-4 col-md-4 text-right page-cta-group">
              <?php if ($dept !== 'All') { ?>
                <a data-toggle="modal" data-target="#addPersonnel" href="#" class="btn btn-primary"><i class="fa fa-plus"></i> Add Personnel</a>
              <?php } ?>
            </div>
          </div>
        </div>
      </section>


 
      <!-- SHS Programs section Section -->
      <section class="mt-30px mb-30px">
        <div class="container-fluid">
          <div class="row">
            <div class="col-lg-12 col-md-12">
              
              <div class="office-picker">
                  <form method="GET" action="list_personnel.php" class="form-inline">
                    <label for="departmentSelect">Department</label>
                    <select name="dept" id="departmentSelect" class="form-control" autocomplete="off" required>
                      <option value="All" <?php echo ($dept === 'All') ? 'selected' : ''; ?>>All Departments</option>
                      <?php
                      try {
                          $dept_off_query = $conn->prepare("SELECT do_id, dept_office_name FROM dept_offices ORDER BY dept_office_name ASC");
                          $dept_off_query->execute();
                          while ($do_row = $dept_off_query->fetch()) {
                              $selected = ($dept === (string)$do_row['do_id']) ? 'selected' : '';
                              echo '<option value="'.htmlspecialchars($do_row['do_id']).'" '.$selected.'>'.htmlspecialchars($do_row['dept_office_name']).'</option>';
                          }
                      } catch (PDOException $e) {
                          error_log("Error fetching departments: " . $e->getMessage());
                      }
                      ?>
                    </select>
                  </form>
              </div>
              <div id="new-updates" class="card updates recent-updated">
                <div id="updates-header" class="card-header d-flex justify-content-between align-items-center">
                  <h2 class="h5 mb-0 w-100">
                    <a data-toggle="collapse" href="#updates-boxKinder" aria-expanded="true" aria-controls="updates-boxKinder">
                      <?php echo $dept === 'All' ? 'All departments' : $dept_name; ?>
                      <i class="fa fa-angle-down" aria-hidden="true"></i>
                    </a>
                  </h2>
                </div>
                
                <div id="updates-boxKinder" role="tabpanel" class="collapse show">
 
                    <?php if($dept==='All'){
                        
                    include('list_personnel_search.php'); 
                    
                    }else{ 
                    
                    include('list_personnel_table.php'); 
                    
                    } ?>
              
                    
                </div>
              </div>
            </div>
            
          </div>
        </div>
        
        <?php include('add_student_modal.php'); ?>
        <?php include('edit_personnel_modal.php'); ?>
                  
      </section>
      
      
      <?php include('footer.php'); ?>
      
    </div>
    
    
    
    <?php include('scripts_files.php'); ?>
    
    <!-- Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    
    <script>
    $(document).ready(function(){
        const picker = $('#departmentSelect');
        const selectedDepartment = picker.find('option').filter(function () { return this.defaultSelected; }).val() || 'All';
        picker.val(selectedDepartment);
        picker.on('change', function () {
            if (this.value !== '') this.form.submit();
        });
        if ($.fn.select2) {
            picker.select2({ width: '100%', placeholder: 'Select a department' });
        }
        // Browser history can restore a previous selection over the URL's department.
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) picker.val(selectedDepartment).trigger('change.select2');
        });
        
    	setInterval(function(){
    		$("#screen").load('add_student_tag.php')
        }, 250);
    });
    </script>
    
    
 
    <script>
    
    $('#blah').attr('src', 'img/avatar-1.jpg');
    
    function readURL(input) {

      if (input.files && input.files[0]) {
        var reader = new FileReader();
    
        reader.onload = function(e) {
          $('#blah').attr('src', e.target.result);
        }
    
        reader.readAsDataURL(input.files[0]);
      }
    }
    
    $("#imgInp").change(function() {
      readURL(this);
    });
    </script>
    
    
 
    
  </body>
</html>