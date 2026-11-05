<?php
namespace App\Services;
use App\Exceptions\LeadConflict;
use App\Exceptions\LeadThrottled;
use App\Models\Lead;
use App\Models\LeadActivity;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class LeadIngestor {
 /** @return array{lead:Lead,duplicate:bool} */
 public function ingest(string $type,array $data,string $requestKey,string $actorHash):array {
  $requestKey=strtolower($requestKey);
  $hash=hash('sha256',json_encode(['type'=>$type,'data'=>$data],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
  try {
   return DB::transaction(function()use($type,$data,$requestKey,$actorHash,$hash){
    $idempotencyLock='idemp:'.hash('sha256',$requestKey);
    DB::table('lead_rate_limits')->insertOrIgnore(['key'=>$idempotencyLock,'attempts'=>0]);
    DB::table('lead_rate_limits')->where('key',$idempotencyLock)->lockForUpdate()->first();
    $old=Lead::where('request_key',$requestKey)->first();
    if($old) {
     if(!hash_equals($old->payload_hash,$hash))throw new LeadConflict();
     return ['lead'=>$old,'duplicate'=>true];
    }
    $rateKey='actor:'.$actorHash;
    DB::table('lead_rate_limits')->insertOrIgnore(['key'=>$rateKey,'attempts'=>0]);
    $rate=DB::table('lead_rate_limits')->where('key',$rateKey)->lockForUpdate()->first();
    $now=now();
    $fresh=!$rate->expires_at || \Illuminate\Support\Carbon::parse($rate->expires_at)->lte($now);
    $attempts=$fresh?0:$rate->attempts;
    if($attempts>=5)throw new LeadThrottled();
    DB::table('lead_rate_limits')->where('key',$rateKey)->update([
       'attempts'=>$attempts+1,
       'expires_at'=>$fresh?$now->copy()->addMinutes(15):$rate->expires_at
    ]);
    $lead=Lead::create(['id'=>'MV-'.Str::uuid()->toString(),'request_key'=>$requestKey,
      'payload_hash'=>$hash,'lead_type'=>$type,'data'=>$data,'actor_hash'=>$actorHash,
      'source'=>'mavvix.com','status'=>'new']);
    LeadActivity::create(['lead_id'=>$lead->id,'action'=>'created','to_status'=>'new','actor_type'=>'api']);
    return ['lead'=>$lead,'duplicate'=>false];
   },3);
  }catch(QueryException $e){
    if(!in_array((int)($e->errorInfo[1]??0),[19,1062],true))throw $e;
    $old=Lead::where('request_key',$requestKey)->first();
    if(!$old)throw $e;
    if(!hash_equals($old->payload_hash,$hash))throw new LeadConflict();
    return ['lead'=>$old,'duplicate'=>true];
  }
 }
}
