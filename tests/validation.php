<?php
// Self-contained regression coverage for the public Gravity Forms callback contract.
define('ABSPATH', __DIR__);
$GLOBALS['test_filters'] = [];
$GLOBALS['test_options'] = [];
function add_action(...$args) {}
function add_filter($name, $callback, $priority=10, $accepted_args=1) { $GLOBALS['test_filters'][$name][] = [$callback,$accepted_args]; }
function get_option($name, $default=[]) { return $GLOBALS['test_options'][$name] ?? $default; }
function rgpost($key) { return $_POST[$key] ?? ''; }
function __($text, $domain='') { return $text; }
require $argv[1];
function validate_rule($post, $context='form-submit', $form_id=2, $valid=true) {
    $_POST=$post;
    $result=['is_valid'=>$valid,'form'=>['id'=>$form_id,'fields'=>[(object)['id'=>22],(object)['id'=>63]]],'failed_validation_page'=>7];
    foreach ($GLOBALS['test_filters']['gform_validation'] as [$callback,$accepted]) {
        $result=call_user_func_array($callback,array_slice([$result,$context],0,$accepted));
    }
    return $result;
}
$count=0;
function check($condition,$message) { global $count; if (!$condition) { fwrite(STDERR,"FAIL: $message\n");exit(1); } $count++; }
$rules=[];
foreach([22,63] as $field) {$rules[]=['form_id'=>2,'trigger_field'=>15,'trigger_value'=>'Combined purchase','target_field'=>$field,'target_value'=>'SHORT_TERM','logic_mode'=>'when_trigger_not_match','action'=>'hide'];}
$GLOBALS['test_options'][KO_GF_Choice_Rules::OPT_SIMPLE]=$rules;
foreach(['form-submit','api-submit','api-validate'] as $context) {
    foreach([22,63] as $field) {
        $r=validate_rule(['input_15'=>'Warranty only','input_'.$field=>'SHORT_TERM|1570'],$context);
        check($r['is_valid']===false,"$context field $field rejects disallowed choice");
        $failed=array_values(array_filter($r['form']['fields'],fn($f)=>!empty($f->failed_validation)));
        check(count($failed)===1 && $failed[0]->id===$field && $failed[0]->validation_message==='This option is not available with your selection.',"correct target and field error");
        check($r['failed_validation_page']===7,'validation metadata preserved');
        $r=validate_rule(['input_15'=>'  COMBINED   purchase  ','input_'.$field=>'SHORT_TERM|1570'],$context);
        check($r['is_valid']===true,'allowed normalized trigger passes');
        check(validate_rule(['input_15'=>'Warranty only','input_'.$field=>'LONG_TERM|2000'],$context)['is_valid']===true,'unrestricted choice passes');
        check(validate_rule(['input_15'=>'Combined purchase','input_'.$field=>'SHORT_TERM'],$context,2,false)['is_valid']===false,'prior validator failure preserved');
    }
}
check(validate_rule(['input_15'=>'Warranty only','input_22'=>'SHORT_TERM'],'form-submit',3)['is_valid']===true,'other form unaffected');
check(validate_rule(['input_15'=>'Warranty only'])['is_valid']===true,'unsubmitted product unaffected');
$callback=$GLOBALS['test_filters']['gform_validation'][0][0];
check($callback(['is_valid'=>true])===['is_valid'=>true],'missing form returns unchanged');
$GLOBALS['test_options'][KO_GF_Choice_Rules::OPT_SIMPLE][0]['logic_mode']='when_trigger_match';
check(validate_rule(['input_15'=>'Combined purchase','input_22'=>'SHORT_TERM'])['is_valid']===false,'match mode blocks matching trigger');
check(validate_rule(['input_15'=>'Warranty only','input_22'=>'SHORT_TERM'])['is_valid']===true,'match mode permits other trigger');
$GLOBALS['test_options'][KO_GF_Choice_Rules::OPT_SIMPLE]=[];
check(validate_rule(['input_15'=>'Warranty only','input_22'=>'SHORT_TERM'])['is_valid']===true,'empty rules pass unchanged');
echo "PASS $count callback regression checks\n";
