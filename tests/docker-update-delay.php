<?php
// Replays nightly checks through the real image age helper; never contacts a registry.
require dirname(__DIR__).'/source/ca.update.applications/usr/local/emhttp/plugins/ca.update.applications/include/helpers.php';
// Each night is [date, digest reported by the registry (null = check failed), expected age (null = unknown)].
$cases=[
 ['same image ages by a day each night',[['2026-12-01 03:20:30','a',0],['2026-12-02 03:20:10','a',1],['2026-12-03 03:20:10','a',2],['2026-12-04 03:20:10','a',3]]],
 ['newer image restarts the delay',[['2026-12-01','a',0],['2026-12-03','a',2],['2026-12-04','b',0],['2026-12-07','b',3]]],
 ['failed check has no age and keeps the first seen date',[['2026-12-01','a',0],['2026-12-02',null,null],['2026-12-04','a',3]]],
 ['failed first check has no age',[['2026-12-01',null,null],['2026-12-02','a',0]]],
 ['clock set back counts as 0',[['2026-12-05','a',0],['2026-12-01','a',0]]],
];
$failures=0;
function check($label,$actual,$expected) {
  global $failures;
  if($actual!==$expected) {$failures++;echo 'FAIL '.$label.': '.json_encode($actual).' expected '.json_encode($expected)."\n";}
  else echo 'PASS '.$label."\n";
}
foreach($cases as [$label,$nights]) {
  $seen=[];$actual=[];
  foreach($nights as [$date,$digest]) {
    [$ages,$seen]=dockerImageAges(['fixture:latest'],['fixture:latest'=>['remote'=>$digest]],$seen,date_create($date));
    $actual[]=$ages['fixture:latest'] ?? null;
  }
  check($label,$actual,array_column($nights,2));
}
$old=['removed:latest'=>['digest'=>'a','firstSeen'=>'2026-12-01']];
check('images no longer in use are dropped from the record',dockerImageAges([],[],$old,date_create('2026-12-02'))[1],[]);
check('damaged record restarts the delay',dockerImageAges(['x'],['x'=>['remote'=>'a']],['x'=>['digest'=>'a','firstSeen'=>'garbage']],date_create('2026-12-02'))[0],['x'=>0]);
$images=['new'=>'n','aged'=>'a','older'=>'o','unknown'=>'u'];
check('only updates that reached the delay are ready',splitDockerUpdatesByAge(['new','aged','older','unknown'],$images,['n'=>2,'a'=>3,'o'=>9],3),[['aged','older'],['new'=>'2 days old','unknown'=>'image age unknown']]);
check('no updates means nothing ready or held',splitDockerUpdatesByAge([],$images,['n'=>2],3),[[],[]]);
echo (count($cases)+4).' cases; '.$failures." failures\n";
exit($failures ? 1 : 0);
