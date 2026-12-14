<?php
defined('ESS') or exit;
$start=strtotime($month.'-01');
$legend=['present'=>'Present','late'=>'Late / early','review'=>'Check','leave'=>'Leave','travel'=>'Travel','rest'=>'Rest / holiday','future'=>'Scheduled'];
?>
<section id="month-grid">
<div class="row spread"><a class="month-step" href="?page=dtr&month=<?=date('Y-m',strtotime('-1 month',$start))?>" aria-label="Previous month">‹</a>
<h2><?=date('F Y',$start)?></h2>
<a class="month-step" href="?page=dtr&month=<?=date('Y-m',strtotime('+1 month',$start))?>" aria-label="Next month">›</a></div>
<div class="month-days">
<?php foreach(['Mo','Tu','We','Th','Fr','Sa','Su'] as $dow)echo '<small>'.$dow.'</small>';
foreach($days as $ymd=>$item):
    $num=(int)substr($ymd,-2);
    $muted=($cut==='1–15' && $num>15) || ($cut==='16–end' && $num<=15);
    if($item['review'])$state='review';
    elseif($item['leave'])$state='leave';
    elseif($item['travel'])$state='travel';
    elseif($item['late'] || $item['early'])$state='late';
    elseif($item['present'])$state='present';
    elseif($item['holiday'] || !$item['scheduled'])$state='rest';
    else $state='future';
    $hint=$item['review']?:$item['label'];
    $attr=$num===1?' style="grid-column:'.date('N',$start).'"':'';
    if($muted){echo '<span class="outside"'.$attr.'>'.$num.'</span>';continue;}
?>
<a class="cal-<?=$state?>" href="#day-<?=$ymd?>"<?=$attr?> <?=($ymd===date('Y-m-d'))?'aria-current="date"':''?> aria-label="<?=h($ymd.' '.$legend[$state].' '.$hint)?>"><?=$num?></a>
<?php endforeach ?>
</div><div class="row month-key"><?php foreach($legend as $key=>$label)echo '<span class="cal-'.$key.'">'.$label.'</span>';?></div>
<small>Select a date to see shift times, punches and corrections.</small>
</section>
