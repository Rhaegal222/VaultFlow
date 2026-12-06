<?php
declare(strict_types=1);
use App\Data\Reconciliation\DateRange;
use App\Enums\InvalidMonthDayPolicy as P;
use App\Enums\RecurrenceFrequency as F;
use App\Services\Accounting\CalendarSchedule;
require __DIR__.'/'.($argv[1] === 'old' ? 'old.php' : 'new.php');
require __DIR__.'/CalendarSchedule.php';
require __DIR__.'/InvalidMonthDayPolicy.php';
require __DIR__.'/RecurrenceFrequency.php';
$s = new CalendarSchedule();
$cases = [
 ['weekly_skipped_local_day','2011-12-23','2011-12-23','2012-01-06',F::Weekly,P::Clamp,null,['2011-12-23','2011-12-30','2012-01-06']],
 ['biweekly_skipped_local_day','2011-12-16','2011-12-16','2012-01-13',F::Biweekly,P::Clamp,null,['2011-12-16','2011-12-30','2012-01-13']],
 ['monthly_skipped_local_day','2011-11-30','2011-11-30','2012-01-31',F::Monthly,P::Clamp,null,['2011-11-30','2011-12-30','2012-01-30']],
 ['explicit_end_skipped_day','2011-12-23','2011-12-23','2012-01-06',F::Weekly,P::Clamp,'2011-12-30',['2011-12-23','2011-12-30']],
 ['leap_clamp','2024-01-31','2024-01-01','2024-04-30',F::Monthly,P::Clamp,null,['2024-01-31','2024-02-29','2024-03-31','2024-04-30']],
 ['leap_skip','2024-01-31','2024-01-01','2024-04-30',F::Monthly,P::Skip,null,['2024-01-31','2024-03-31']],
 ['leap_reject','2024-01-31','2024-01-01','2024-04-30',F::Monthly,P::Reject,null,'InvalidArgumentException'],
 ['invalid_date','2011-12-32','2011-12-01','2012-01-31',F::Monthly,P::Clamp,null,'InvalidArgumentException'],
 ['dst_weekly','2024-03-24','2024-03-24','2024-04-07',F::Weekly,P::Clamp,null,['2024-03-24','2024-03-31','2024-04-07']],
 ['inclusive_single_day','2011-12-30','2011-12-30','2011-12-30',F::Annual,P::Clamp,null,['2011-12-30']],
];
$fail=0;$total=0;
foreach (['UTC','Europe/Rome','Pacific/Apia'] as $tz) {
 date_default_timezone_set($tz);
 foreach ($cases as [$name,$anchor,$start,$end,$freq,$policy,$ends,$expected]) {
  try {$actual=$s->dates($anchor,$freq,new DateRange($start,$end),$policy,$ends);} catch (InvalidArgumentException $e) {$actual='InvalidArgumentException';}
  ++$total;
  if ($actual!==$expected) {++$fail; echo json_encode([$tz,$name,$expected,$actual],JSON_THROW_ON_ERROR),"\n";}
 }
}
echo "{$argv[1]}: ".($total-$fail)."/$total passed\n";
exit($fail?1:0);
