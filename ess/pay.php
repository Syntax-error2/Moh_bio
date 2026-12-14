<?php
defined('ESS') or exit;

// Payroll is visible only after HR releases a completed, paid detail.
function releasePay($run,$publish){
    global $admin;
    check($admin && $run>0);
    check(scalar("SELECT run_id FROM pr_tbl_payroll_runs WHERE run_id=? AND run_status='completed' FOR UPDATE",$run),'Choose a completed run.');
    $rows=sql("SELECT detail_id,personnel_id,payment_status FROM pr_tbl_payroll_run_details WHERE run_id=? FOR UPDATE",$run)->fetchAll();
    foreach($rows as $item){
        $who=$item['personnel_id'];
        if($publish && $item['payment_status']!=='paid')continue;
        $ref='Pay detail #'.$item['detail_id'];
        $visible=scalar("SELECT action FROM ess_events WHERE target=? AND note=? AND action IN ('Payslip released','Payslip withdrawn') ORDER BY id DESC LIMIT 1",$who,$ref)==='Payslip released';
        if($visible===$publish)continue;
        audit($publish?'Payslip released':'Payslip withdrawn',$who,null,$ref);
        if($publish)notify($who,null,'New payslip in My records');
    }
}
function payControls(){
    echo '<section><h2>Payslip publishing</h2><p>Release paid entries from a completed run to their individual owners. Held and pending entries remain hidden.</p>';
    $runs=sql("SELECT r.run_id,r.run_name,r.pay_period_start,r.pay_period_end,SUM(d.payment_status='paid') paid FROM pr_tbl_payroll_runs r JOIN pr_tbl_payroll_run_details d USING(run_id) WHERE run_status='completed' GROUP BY r.run_id,r.run_name,r.pay_period_start,r.pay_period_end ORDER BY r.run_id DESC")->fetchAll();
    if(!$runs)echo '<small>No completed payroll runs.</small>';
    foreach($runs as $run){
        line($run['run_name'],$run['pay_period_start'].' – '.$run['pay_period_end'].' · '.$run['paid'].' paid');
        beginForm();hidden('run',$run['run_id']);
        echo '<label><input type="checkbox" required> Confirm this payroll run</label>';
        button('publishPay','Release paid slips');button('withdrawPay','Withdraw slips','quiet');echo '</form>';
    }
    echo '</section>';
}
function myPay(){
    global $pid;
    $rows=sql("SELECT r.run_id,r.run_name,r.pay_period_start,r.pay_period_end,d.detail_id,d.gross_pay,d.total_deductions,d.net_pay FROM pr_tbl_payroll_run_details d JOIN pr_tbl_payroll_runs r USING(run_id)
        WHERE d.personnel_id=? AND r.run_status='completed' AND d.payment_status='paid'
        AND (SELECT e.action FROM ess_events e WHERE e.target=d.personnel_id AND e.note=CONCAT('Pay detail #',d.detail_id) AND e.action IN ('Payslip released','Payslip withdrawn') ORDER BY e.id DESC LIMIT 1)='Payslip released'
        ORDER BY r.pay_period_end DESC", $pid)->fetchAll();
    echo '<section><h2>My payslips</h2>';
    if(!$rows)echo '<p>No published payroll statements yet. Check released files below for uploaded copies.</p>';
    foreach($rows as $row){
        echo '<details class="person"><summary>'.h($row['run_name'].' · '.$row['pay_period_start'].' – '.$row['pay_period_end']).'</summary>';
        $args=[$pid,$row['run_id'],$row['detail_id']];
        foreach(sql('SELECT income_title,amount FROM pr_tbl_payroll_run_income WHERE personnel_id=? AND run_id=? AND detail_id=?',...$args) as $item)line($item['income_title'],'₱'.number_format($item['amount'],2));
        line('Gross pay','₱'.number_format($row['gross_pay'],2));
        foreach(sql('SELECT deduction_title,employee_amount FROM pr_tbl_payroll_run_deductions WHERE personnel_id=? AND run_id=? AND detail_id=?',...$args) as $item)line($item['deduction_title'],'₱'.number_format($item['employee_amount'],2));
        line('Total deductions','₱'.number_format($row['total_deductions'],2));
        line('Net pay','₱'.number_format($row['net_pay'],2));
        echo '</details>';
    }
    echo '</section>';
}
