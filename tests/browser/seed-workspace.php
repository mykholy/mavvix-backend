<?php
use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Str;
require __DIR__.'/../../vendor/autoload.php';
$app=require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if(!$app->environment('testing') || config('database.default')!=='sqlite' || !str_starts_with((string)config('database.connections.sqlite.database'),(string)getenv('RUNNER_TEMP').'/mavvix-filament-qa/'))throw new RuntimeException('Disposable browser fixture only');
foreach([320,390,768,1440] as $width){
 $user=User::create(['name'=>'Fixture Administrator','email'=>'fixture-'.$width.'@example.test','password'=>'Fixture-only-local-password-2026','is_admin'=>true,'is_active'=>true]);
 $secrets=[320=>'JBSWY3DPEHPK3PXP',390=>'JBSWY3DPEHPK3PXQ',768=>'JBSWY3DPEHPK3PXR',1440=>'JBSWY3DPEHPK3PXS'];
 $user->saveAppAuthenticationSecret($secrets[$width]);
}
foreach([['contact','Fixture Customer','Website','qualified'],['contact','Fixture Referral',Lead::REFERRAL_SERVICE,'new'],['partner','Fixture Agency',null,'new']] as [$type,$name,$service,$status]){
 Lead::create(['id'=>'MV-'.Str::uuid(),'request_key'=>(string)Str::uuid(),'payload_hash'=>hash('sha256',$name),'lead_type'=>$type,'data'=>array_merge(['locale'=>'ar','name'=>$name,'requestedService'=>$service,'attribution'=>['utmSource'=>'qa-fixture','utmCampaign'=>'fixture-campaign']],$type==='partner'?['agency'=>'Fixture Studio','need'=>'Backend','model'=>'White label','timeline'=>'Next month','preferredChannel'=>'email','brief'=>'Synthetic agency collaboration fixture only.']:['phone'=>'0000000000','description'=>'Synthetic lead detail fixture only.','preferredContact'=>'WhatsApp']),'source'=>'fixture','actor_hash'=>hash('sha256',$name),'status'=>$status]);
}
