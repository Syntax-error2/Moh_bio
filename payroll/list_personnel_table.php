
                    <div class="col-lg-12" style="margin-bottom: 12px;">
                    <div class="table-responsive" style="margin-top: 12px;">
                    
                    <table id="" class="display" style="width:100%">
                      
                        <thead>
                          <tr>
                            <th>Action</th>
                            <th style="text-align: center;">Image<br /><small>ID Code</small></th>
                            <th>Fullname</th>
                            <th>Reports</th>
                          </tr>
                        </thead>
                      
                      <tbody>
                      
                            <?php
                            
                            $staff_query = $conn->prepare("SELECT * FROM personnels WHERE do_id=? AND ((separation_date IS NULL OR separation_date = '' OR separation_date = '  /  /    ')) ORDER BY lname, fname ASC");
                            $staff_query->execute([$_GET['dept']]);
                            while ($staff_row = $staff_query->fetch()){
                                
                            $personnel_id=$staff_row['personnel_id'];
                            
                            ?>
           
                        <tr>
                        
                            <td style="vertical-align: middle;">
                            <a title="View payroll personnel records..." style="color: white !important; margin-top: 3px;" href="list_personnel_income.php?dept=<?php echo $staff_row['do_id']; ?>&personnel_id=<?php echo $personnel_id; ?>" class="btn btn-info btn-sm"><i class="fa fa-info-circle"></i> View Details</a>
                            </td>
                            
                            <td style="text-align: center;">
                            <img src="../personnelImg/<?php if($staff_row['img'] != ""){ echo $staff_row['img']; }else{ echo "nss.jpg"; } ?>" width="80" height="80" class="img-fluid rounded" style="margin-bottom: 8px;" />
                            <br />
                            <small><?php echo $staff_row['personnel_id_code']; ?></small>
                            </td>
                          
                            <td>
                            <?php
                            
                            
                            if($staff_row['suffix']=="-")
                            {
                                
                            echo $staff_row['fname']." ".substr($staff_row['mname'], 0,1).". ".$staff_row['lname'];
                            
                            }else{
                                
                            echo $staff_row['fname']." ".substr($staff_row['mname'], 0,1).". ".$staff_row['lname']." ".$staff_row['suffix'];
                            
                            } ?>
                            </td>
                           
                            <td>
                            
                            <button data-toggle="dropdown" type="button" class="btn btn-outline-primary dropdown-toggle"><i class="fa fa-print"></i> Reports <i class="caret"></i></button>
                            
                            <div class="dropdown-menu">
                            
                            <a title="View Income & Compensation..." href="list_personnel_income.php?dept=<?php echo urlencode($staff_row['do_id']); ?>&personnel_id=<?php echo urlencode($personnel_id); ?>" class="dropdown-item"><i class="fa fa-money"></i> Income &amp; Compensation</a>
                            <a title="View Deductions..." href="list_personnel_deductions.php?dept=<?php echo urlencode($staff_row['do_id']); ?>&personnel_id=<?php echo urlencode($personnel_id); ?>" class="dropdown-item"><i class="fa fa-minus-circle"></i> Deductions</a>
                            <a title="View Pay History..." href="list_personnel_pay_history.php?dept=<?php echo urlencode($staff_row['do_id']); ?>&personnel_id=<?php echo urlencode($personnel_id); ?>" class="dropdown-item"><i class="fa fa-history"></i> Pay History</a>
                            <div class="dropdown-divider"></div>
                            <a title="Generate Payslip..." href="generate_payslip.php?dept=<?php echo urlencode($staff_row['do_id']); ?>&personnel_id=<?php echo urlencode($personnel_id); ?>" target="_blank" class="dropdown-item"><i class="fa fa-print"></i> Generate Payslip</a>
                            <a title="Open HRIS Personnel Profile..." href="../list_personnel_individual_details.php?dept=<?php echo urlencode($staff_row['do_id']); ?>&personnel_id=<?php echo urlencode($personnel_id); ?>" class="dropdown-item"><i class="fa fa-user"></i> HRIS Profile &amp; DTR</a>
                           
                            </div>
                        
                           </td>
                           
                        </tr>
                        
                        <?php } ?>
                         
                      </tbody>
                      
                    </table>
                    
                    </div>
                    </div>
