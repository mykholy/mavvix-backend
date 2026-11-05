<?php
namespace App\Console\Commands;
use App\Models\Lead;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class ImportLegacyLeads extends Command {
 protected $signature='mavvix:import-legacy {file : Private path to a JSON array export} {--commit : Import; defaults to dry run}';
 protected $description='Validate and optionally import legacy Supabase leads preserving IDs';
 public function handle():int {
  $path=realpath((string)$this->argument('file'));
  if(!$path||!is_file($path)||!is_readable($path)||filesize($path)>25_000_000){
   $this->error('Supply a readable private export up to 25 MB.');return self::FAILURE;
  }
  $root=realpath(public_path());
  if($root && str_starts_with($path,$root.DIRECTORY_SEPARATOR)){
   $this->error('Do not store customer exports inside public/.');return self::FAILURE;
  }
  $records=json_decode(file_get_contents($path),true);
  if(!is_array($records)||!array_is_list($records)){
   $this->error('Expected a JSON array of lead records.');return self::FAILURE;
  }
  $seenIds=[];$seenKeys=[];$fresh=[];$duplicates=0;
  foreach($records as $row){
   if(!is_array($row)||!preg_match('/^MV-[0-9a-f-]{36}$/i',(string)($row['id']??''))||
     !Str::isUuid((string)($row['request_key']??''))||
     !preg_match('/^[a-f0-9]{64}$/i',(string)($row['payload_hash']??''))||
     !in_array($row['lead_type']??null,['contact','partner'],true)||
     !in_array($row['status']??'new',['new','contacted','qualified','booked','won','lost'],true)||
     !is_array($row['data']??null)||!is_string($row['created_at']??null)||!strtotime($row['created_at'])){
      $this->error('Invalid export record; no rows imported.');return self::FAILURE;
   }
   $id=$row['id'];$key=strtolower($row['request_key']);
   if(isset($seenIds[$id])||isset($seenKeys[$key])){
    $this->error('Duplicate IDs or keys in export; no rows imported.');return self::FAILURE;
   }
   $seenIds[$id]=true;$seenKeys[$key]=true;
   $old=Lead::where('id',$id)->orWhere('request_key',$key)->first();
   if($old){
    if($old->id!==$id||strtolower($old->request_key)!==$key||!hash_equals($old->payload_hash,$row['payload_hash'])){
     $this->error('Existing record conflict; no rows imported.');return self::FAILURE;
    }
    $duplicates++;continue;
   }
   $fresh[]=$row;
  }
  $this->info(count($records).' inspected; '.count($fresh).' new; '.$duplicates.' already present.');
  if(!$this->option('commit')){$this->warn('Dry run only. Use --commit after backups.');return self::SUCCESS;}
  DB::transaction(function()use($fresh){
   foreach($fresh as $row)Lead::create([
    'id'=>$row['id'],'request_key'=>strtolower($row['request_key']),
    'payload_hash'=>$row['payload_hash'],'lead_type'=>$row['lead_type'],
    'data'=>$row['data'],'status'=>$row['status']??'new','source'=>'supabase-import',
    'actor_hash'=>hash('sha256','legacy:'.$row['request_key']),
    'created_at'=>$row['created_at'],'updated_at'=>$row['updated_at']??$row['created_at']
   ]);
  });
  $this->info(count($fresh).' imported. Reconcile IDs and counts before cutover.');
  return self::SUCCESS;
 }
}
