<!-- edit Class Modal -->
                  <div id="updateMonthlyLog<?php echo $staff_row['RFTag_id']; ?>" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
                    <div role="document" class="modal-dialog">
                      <div class="modal-content">
                      <form action="save_updateMonthlyLog.php?dept=<?php echo htmlspecialchars($_GET['dept'] ?? '', ENT_QUOTES, 'UTF-8'); ?>&personnel_id=<?php echo htmlspecialchars($_GET['personnel_id'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" method="POST">
                     
                      <input name="RFTag_id" value="<?php echo $staff_row['RFTag_id']; ?>" type="hidden" />
                      
                        <div class="modal-header">
                          <h5 id="exampleModalLabel" class="modal-title">ADD DTR NOTES</h5>
                          <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true" class="fa fa-times"></span></button>
                        </div>
                        
                        
                  
                  
                        <?php
                        /* if(date('m')=="01")
                        {
                            $mmWords="January";
                        }
                        
                        if(date('m')=="02")
                        {
                            $mmWords="February";
                        }
                        
                        if(date('m')=="03")
                        {
                            $mmWords="March";
                        }
                        
                        if(date('m')=="04")
                        {
                            $mmWords="April";
                        }
                        
                        if(date('m')=="05")
                        {
                            $mmWords="May";
                        }
                        
                        
                        if(date('m')=="06")
                        {
                            $mmWords="June";
                        }
                        
                        
                        if(date('m')=="07")
                        {
                            $mmWords="July";
                        }
                        
                        
                        if(date('m')=="08")
                        {
                            $mmWords="August";
                        }
                        
                        
                        if(date('m')=="09")
                        {
                            $mmWords="September";
                        }
                        
                        if(date('m')=="10")
                        {
                            $mmWords="October";
                        }
                        
                        
                        if(date('m')=="11")
                        {
                            $mmWords="November";
                        }
                        
                        
                        if(date('m')=="12")
                        {
                            $mmWords="December";
                        }
                         */ ?>
                        <div style="margin: 10px 10px 10px 12px;" class="form-group row">
                        
                        <!-- jQuery is already loaded by the parent page -->
                        
                        <div class="col-lg-12">
                            <div class="row">
                            
                            <div class="col-lg-12">
                                <div class="row">
                                  <div class="col-md-12">
                                    <select name="remarks" class="form-control">
                                    <option>-</option>
                                    <option>VACATION LEAVE</option>
                                    <option value="Mandatory/Forced Leave">Mandatory/Forced Leave</option>
                                    <option>SICK LEAVE</option>
                                    <option>WELLNESS LEAVE</option>
                                    <option>EMERGENCY LEAVE</option>
                                    <option>TERMINAL LEAVE</option>
                                    <option>MATERNITY LEAVE (RA 8282)</option>
                                    <option>PATERNITY LEAVE (RA 8187)</option>
                                    <option>PARENTAL LEAVE for SOLO PARENTS (RA 8972)</option>
                                    <option>OFFICIAL BUSINESS TRIP</option>
                                    <option>SEMINAR</option>
                                    <option value="NULL">VOID DTR NOTE</option>
                                    </select>
                                    <small class="form-text">Select Notation Type</small>
                                  </div>
                                </div>
                              </div>
                              
                                <div class="col-md-12">
                                <div class="my-form">
           
                                        <p class="text-box">
                                            <label for="box1">Date No. <span class="box-number">1</span></label>
                                            <input type="date" class="form-control" name="con1" id="box1" required="true" />
                                            
                                        </p>
                                        <p><a class="add-box" style="background-color: green; border: 1px solid blue; color: white; padding: 4px 8px 4px 8px; cursor: pointer;"><small>Add Date</small></a></p>
                                  
                                </div>
                                </div>
                                
                                
                                <div class="col-md-12">
                                <input name="no_of_days" class="form-control" type="number" min="1" max="200" step="1" value="1" />
                                <small>Total Number of Days</small>
                                </div>
                                <script>
                                (function(){
                                    if (window.__updateMonthlyLogModalBound) return;
                                    window.__updateMonthlyLogModalBound = true;
                                    function bindUpdateMonthlyLog($){
                                        function isForcedLeaveSelected($modal) {
                                            var r = $modal.find('select[name="remarks"]').val();
                                            return (r === 'Mandatory/Forced Leave' || r === 'Forced Leave' || r === 'Force Leave');
                                        }

                                        $(document).on('click', '.modal[id^="updateMonthlyLog"] .my-form .add-box', function(){
                                            var $modal = $(this).closest('.modal');
                                            var currentCount = $modal.find('.text-box').length;
                                            if (isForcedLeaveSelected($modal) && currentCount >= 5) {
                                                alert('Mandatory/Forced Leave is strictly limited to a maximum of 5 days only!');
                                                return false;
                                            }
                                            var n = currentCount + 1;
                                            if( 30 < n ) {
                                                alert('Maximum number of dates reached!');
                                                return false;
                                            }
                                            var box_html = $('<p class="text-box"><label for="box' + n + '">Date No. <span class="box-number">' + n + '</span></label> <input type="date" class="form-control" name="con' + n + '" id="box' + n + '" required="true" /><a style="background-color: red; border: 1px solid black; color: white; padding: 4px 8px 4px 8px; cursor: pointer; margin-top:4px;" class="remove-box"><small>Remove</small></a></p>');
                                            box_html.hide();
                                            $modal.find('.my-form p.text-box:last').after(box_html);
                                            box_html.fadeIn('slow');
                                            return false;
                                        });
                                        $(document).on('click', '.modal[id^="updateMonthlyLog"] .my-form .remove-box', function(){
                                            var $modal = $(this).closest('.modal');
                                            $(this).parent().css( 'background-color', '#FF6C6C' );
                                            $(this).parent().fadeOut("slow", function() {
                                                $(this).remove();
                                                $modal.find('.box-number').each(function(index){
                                                    $(this).text( index + 1 );
                                                });
                                            });
                                            return false;
                                        });

                                        $(document).on('change', '.modal[id^="updateMonthlyLog"] select[name="remarks"]', function(){
                                            var $modal = $(this).closest('.modal');
                                            if (isForcedLeaveSelected($modal)) {
                                                var $noDays = $modal.find('input[name="no_of_days"]');
                                                $noDays.attr('max', '5');
                                                if (parseInt($noDays.val(), 10) > 5) {
                                                    $noDays.val(5);
                                                }
                                                var $boxes = $modal.find('.text-box');
                                                if ($boxes.length > 5) {
                                                    alert('Mandatory/Forced Leave allows a maximum of 5 days only. Extra date fields have been removed.');
                                                    $boxes.slice(5).remove();
                                                    $modal.find('.box-number').each(function(index){
                                                        $(this).text( index + 1 );
                                                    });
                                                }
                                            } else {
                                                $modal.find('input[name="no_of_days"]').attr('max', '200');
                                            }
                                        });

                                        $(document).on('input change', '.modal[id^="updateMonthlyLog"] input[name="no_of_days"]', function(){
                                            var $modal = $(this).closest('.modal');
                                            if (isForcedLeaveSelected($modal)) {
                                                var val = parseInt($(this).val(), 10);
                                                if (val > 5) {
                                                    alert('Mandatory/Forced Leave is strictly limited to a maximum of 5 days only!');
                                                    $(this).val(5);
                                                }
                                            }
                                        });

                                        $(document).on('submit', '.modal[id^="updateMonthlyLog"] form', function(e){
                                            var $modal = $(this).closest('.modal');
                                            if ($modal.length && isForcedLeaveSelected($modal)) {
                                                var daysVal = parseInt($modal.find('input[name="no_of_days"]').val(), 10) || 0;
                                                var boxLen = $modal.find('.text-box').length;
                                                if (daysVal > 5 || boxLen > 5) {
                                                    alert('Error: Mandatory/Forced Leave is strictly limited to a maximum of 5 days only!');
                                                    e.preventDefault();
                                                    return false;
                                                }
                                            }
                                        });
                                    }
                                    if (window.jQuery) {
                                        window.jQuery(function($){ bindUpdateMonthlyLog($); });
                                    } else {
                                        document.addEventListener('DOMContentLoaded', function(){
                                            if (window.jQuery) bindUpdateMonthlyLog(window.jQuery);
                                        });
                                    }
                                })();
                                </script>

                            </div>
                        </div>
 
                               
                              <?php
                              
                              $pcfg_query = $conn->query("SELECT * FROM travel_num_generator");
                              $pcfg_row = $pcfg_query->fetch();
                         
                             
                              if($pcfg_row && date('m')==($pcfg_row['mm'] ?? '')){
                                $pc_sequence=((int)($pcfg_row['sequence'] ?? 0))+1;
                                $pcf_mm=$pcfg_row['mm'];
                              }else{
                                $pc_sequence=1;
                                $pcf_mm=date('m');
                              }
                              
                               
                              if($pc_sequence>=0 AND $pc_sequence<=9)
                              {
                                
                                $new_pcs="00".$pc_sequence;
                             
                              }elseif($pc_sequence>9 AND $pc_sequence<=99)
                              {
                                
                                $new_pcs="0".$pc_sequence;
                              }else{
                                $new_pcs=$pc_sequence;
                              } ?>
                              <div class="col-sm-12">
                                <div class="row">
                                
                                <div class="col-md-12">
                                <p style="font-size: small;">Ignore form below if type of note is <strong>ON LEAVE</strong></p>
                                </div>
                                
                                <div class="col-lg-12">
                                <div class="row">
                                  <div class="col-md-6">
                                    <input type="checkbox" name="add_to" /> <small>Add as Travel Order</small><br />
                                    <small>Travel Code: <?php echo $pcf_mm.'-'.$new_pcs.'-'.date('Y'); ?></small>
                                    
                                    <input value="<?php echo $pc_sequence; ?>" name="new_tng_sequence" type="hidden" />
                                    <input type="hidden" name="travel_code" value="<?php echo $pcf_mm.'-'.$new_pcs.'-'.date('Y'); ?>"/>
                                    
                                  </div>
                                  
                                  <div class="col-md-6">
                                    <input type="checkbox" name="add_201_sr" /> <small>Add to 201 Seminar Records</small>
                                  </div>
                     
                                </div>
                              </div>
                              
                                  <div class="col-md-12">
                                    <input name="purpose_title" type="text" class="form-control" />
                                    <small class="form-text">Travel Purpose / Seminar Title</small>
                                  </div>
                                  
                                  <div class="col-md-12">
                                    <input name="description" type="text" class="form-control" />
                                    <small class="form-text">Description</small>
                                  </div>
                                  
                                  <div class="col-md-12">
                                    <input name="location_venue" type="text" class="form-control" />
                                    <small class="form-text">Travel Location / Seminar Venue</small>
                                  </div>  
                                </div>
                              </div>
                              
                            </div>
                    
             
                         
                          <div class="modal-footer">
                          <button name="updateDTRLog" type="submit" class="btn btn-primary">SAVE DTR NOTE</button>
                          </div>  
                         
 
                            
                </form>     
                      </div>
                    </div>
                  </div>
                  <!-- end edit Class Modal -->