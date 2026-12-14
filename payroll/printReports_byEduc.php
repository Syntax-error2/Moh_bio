<!DOCTYPE html>
<html>

  <?php
  
   include('session.php');
   
   include('header.php');
   
    if(isset($_POST['educFilter'])){
        
    $degree=$_POST['degree'];
    $school_name=$_POST['school_name'];
    
    }else{
        
    $degree='ALL';
    $school_name='ALL';
    
    }  
   
   ?>
  
  <body>
  
  <?php include('menu_sidebar.php'); ?>
  

    <div class="page">

    <?php include('navbar_header.php'); ?>
    
    
    <!-- Breadcrumb-->
      <div class="breadcrumb-holder">
        <div class="container-fluid">
          <ul class="breadcrumb">
            <li style="color: blue"><strong style="margin-right: 4px;"><?php echo $schoolName; ?> | </strong></li>
            <li class="breadcrumb-item"><a href="home.php">Home</a></li>
            <li class="breadcrumb-item active">Print Reports</li>
          </ul>
        </div>
      </div>
      
      
      
      
      <!-- SHS Programs section Section -->
      <section class="mt-30px mb-30px">
        <div class="container-fluid">
          <div class="row">
            <div class="col-lg-12 col-md-12">
              
              
              <!-- kinder 1     -->
              <div id="new-updates" class="card updates recent-updated">
                <div id="updates-header" class="card-header d-flex justify-content-between align-items-center">
                  <h2 class="h5 display">
                  <a data-toggle="collapse" data-parent="#new-updates" href="#updates-boxKinder" aria-expanded="true" aria-controls="updates-boxKinder"><strong style="font-weight: bold !important;">REPORTS</strong></a>
                  </h2><a data-toggle="collapse" data-parent="#new-updates" href="#updates-boxKinder" aria-expanded="true" aria-controls="updates-boxKinder"><i class="fa fa-angle-down"></i></a>
                </div>
                <div id="updates-boxKinder" role="tabpanel" class="collapse show">
                    
                    <table>
                    <tr>
                    <td style="background-color: white;  border: none;">
                    
                        <div class="dropdown" style="margin-left: 8px;"><a href="printReports.php" class="dropbtn" style="color: white;">ATTENDANCE REPORTS</a></div>
                        
                        <div class="dropdown" style="margin-left: 8px;">
                        
                          <button class="dropbtn">PERSONNEL REPORTS</button>
                          
                          <div class="dropdown-content">
                            <a href="printReports_byAge.php?crw=AGE">Age with Date of Birth</a>
                            <a href="printReports_byEduc.php?crw=EDUCATION">Educational Attainment</a>
                            <a href="printReports_bySeminar.php?crw=SEMINAR">Seminars Attended</a>
                            <a href="printReports_byService.php?crw=SERVICE">Date Hired with No. of Years</a>
                          </div>
                          
                        </div>
                        
                        <div class="dropdown" style="margin-left: 8px;">
                        
                          <button class="dropbtn">COMPANY REPORTS</button>
                          
                          <div class="dropdown-content">
                            <a href="#">Calendar</a>
                          </div>
                          
                        </div>
                        
                    </td>
                    </tr>
                    
                    <tr>
                    <td style="background-color: white;  border: none;">
                    <strong style="margin-left: 8px; font-size: 18px;">PERSONNEL REPORTS: EDUCATIONAL ATTAINMENT</strong>
                    </td>
                    </tr>
                    </table>
                 
                <table>
                <tr>
                <form method="POST">
                <td style="border: none; background-color: white;  text-align: right;">Filter by Degree &amp; School Name<br /><br /></td>
                 
                <td style="border: none; background-color: white;">
                <select name="degree" class="form-control">
                <option><?php echo $degree; ?></option>
                <option>Elementary</option>
                <option>High School</option>
                <option>Undergrad</option>
                <option>Bachelors</option>
                <option>Masters</option>
                <option>Doctors</option>
                <option>Others</option>
                <option>ALL</option>
                </select>
                <small>Select Degree</small>
                </td>
                
                <td style="border: none; background-color: white;">
                <select name="school_name" class="form-control">
                <option><?php echo $school_name; ?></option>
                <?php
                $pebSName_query = $conn->query("SELECT DISTINCT school_name FROM personnel_educ_bg ORDER BY school_name ASC") ;              
                while($pebSN_row=$pebSName_query->fetch()){ ?>
                
                <option><?php echo $pebSN_row['school_name']; ?></option>
                
                <?php } ?>
                
                <option>ALL</option>
                </select>
                <small>School Name</small>
                </td>
                
                
                
                <td style="border: none; background-color: white;">
                <button name="educFilter" class="btn btn-primary">Filter</button><br /><br />
                </td>
                </form>   
                
                <td style="border: none; background-color: white;">
                
                
                <a data-toggle="modal" data-target="#print_filter" style="color: white;" class="btn btn-info"><i class="fa fa-print"></i> Print</a>
 
                <!-- report filter Modal -->
                  <div id="print_filter" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
                    <div role="document" class="modal-dialog">
                      <div class="modal-content">
                      
                      <form action="checkReportFilter.php?degree=<?php echo $degree; ?>&school_name=<?php echo $school_name; ?>" method="POST">
      
                        <div class="modal-header">
                          <h5 id="exampleModalLabel" class="modal-title">PRINT SCHOLASTIC RECORDS</h5>
                          <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true" class="fa fa-times"></span></button>
                        </div>
                        
                        <div class="modal-body">
  
                            <div class="form-group row">
                              <label class="col-sm-4 form-control-label">Print Output:</label>
                              <div class="col-sm-8">
                                <select name="print_output" class="form-control">
                                <option>Male Only</option>
                                <option>Female Only</option>
                                <option>Male-Female</option>
                                <option>All-Mixed</option>
                                </select>
                              </div>
                            </div> 
                          
                        </div>
                        
                        <div class="modal-footer">
                          <a href="#" data-dismiss="modal" class="btn btn-secondary" style="color: white;">Cancel</a>
                          <button name="print_filter_byEduc" type="submit" class="btn btn-primary">Print</button>
                        </div>
                        </form>
                      </div>
                    </div>
                  </div>
                  <!-- end report filter Modal -->
                <br /><br />
                </td>
                
                </tr>
                </table>
                 
                <hr />
                
                    <div class="col-lg-12">
                    <div class="table-responsive" style="margin-top: 12px;">
                    <table id="" class="display" style="width:100%">
                          <thead>
                            <tr>
                              <th>PERSONNEL</th>
                              <th>DEGREE</th>
                              <th>COURSE</th>
                              <th>UNITS</th>
                              <th>YEAR GRADUATED</th>
                              <th>SCHOOL</th>
                            </tr>
                          </thead>
                          <tbody>
                          
                                <?php
                                
                              
                                if($degree == 'ALL' AND $school_name == 'ALL'){
                                    $peb_query = $conn->query("SELECT * FROM personnel_educ_bg ORDER BY school_name ASC") ;
                                
                                }elseif($degree != 'ALL' AND $school_name == 'ALL'){
                                    
                                    $peb_query = $conn->prepare("SELECT * FROM personnel_educ_bg WHERE degree=? ORDER BY school_name ASC");
                                    $peb_query->execute([$degree]);
                                
                                }elseif($degree == 'ALL' AND $school_name != 'ALL'){
                                    
                                    $peb_query = $conn->prepare("SELECT * FROM personnel_educ_bg WHERE school_name=? ORDER BY school_name ASC");
                                    $peb_query->execute([$school_name]);
                                
                                
                                }else{
                                    
                                    $peb_query = $conn->prepare("SELECT * FROM personnel_educ_bg WHERE degree=? AND school_name=? ORDER BY degree ASC");
                                    $peb_query->execute([$degree, $school_name]);
                                
                                }
                                
                                while ($peb_row = $peb_query->fetch())
                                {
                                    
                                //$printDataAge_query = $conn->query("SELECT lname, fname, mname, suffix, do_id, des_id FROM personnels WHERE personnel_id='$peb_row[personnel_id]' AND ((separation_date IS NULL OR separation_date = '' OR separation_date = '  /  /    '))");
                                $printDataAge_query = $conn->prepare("SELECT lname, fname, mname, suffix, do_id, des_id FROM personnels WHERE personnel_id=?");
                                $printDataAge_query->execute([$peb_row['personnel_id']]);
                                $printDA_row=$printDataAge_query->fetch(); 
                      
                                ?>
                                    
     
               
                            <tr>
                            <td>
                                    <?php
                                    //echo $peb_row['personnel_id'];
                                    
                                    if(!empty($printDA_row)){
                                    if($printDA_row['suffix'] == "-")
                                    {
                                        
                                    echo $printDA_row['lname'].", ".$printDA_row['fname']." ".substr($printDA_row['mname'], 0,1).". ";
                                    
                                    }else{
                                        
                                    echo $printDA_row['lname'].", ".$printDA_row['fname']." ".substr($printDA_row['mname'], 0,1).". ".$printDA_row['suffix'];
                                    
                                    } } ?>
                            </td>
                                                        
                            <td><?php echo $peb_row['degree']; ?></td>
                            <td><?php echo $peb_row['course_details']; ?></td>
                            <td><?php echo $peb_row['units']; ?></td>
                            <td><?php echo $peb_row['year_grad']; ?></td>
                            <td><?php echo $peb_row['school_name']; ?></td>
                            </tr>
                              
                            
                            
                             <?php } ?>
                           
                          </tbody>
                        </table>
                        </div>
                        </div>
                 
           
                   
                </div>
              </div>
              <!-- kinder End-->
              
              
              
            </div>
            
          </div>
        </div>
        
        <?php include('../add_client_comp_modal.php'); ?>
                  
      </section>
      
      
      <?php include('footer.php'); ?>
      
    </div>
    
    <?php include('scripts_files.php'); ?>

     
    
  </body>
</html>
