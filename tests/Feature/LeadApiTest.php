<?php
namespace Tests\Feature;
use App\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;
class LeadApiTest extends TestCase {
 use RefreshDatabase;
 private const TOKEN='local-fixture-private-bearer-secret-at-least-32-bytes';
 protected function setUp():void {parent::setUp();config(['mavvix.ingest_token_sha256'=>hash('sha256',self::TOKEN)]);}
 private function payload():array {return ['type'=>'contact','data'=>[
   'locale'=>'ar','name'=>'Test Customer','phone'=>'01000000000',
   'requestedService'=>'WhatsApp Automation','description'=>'Fixture for automated tests only.'
  ]];}
 private function sendLead(array $payload,string $key,string $actor='a'): \Illuminate\Testing\TestResponse {
  return $this->withHeaders(['Authorization'=>'Bearer '.self::TOKEN,'Idempotency-Key'=>$key,
    'X-Mavvix-Actor'=>hash('sha256',$actor)])->postJson('/api/v1/leads',$payload);
 }
 public function test_authenticated_intake_and_idempotent_retry():void {
  $key=(string)Str::uuid();$payload=$this->payload();
  $first=$this->sendLead($payload,$key);$first->assertCreated()->assertJsonPath('ok',true);
  $id=$first->json('requestId');
  $this->assertMatchesRegularExpression('/^MV-[0-9a-f-]{36}$/',$id);
  $this->sendLead($payload,$key)->assertOk()->assertJsonPath('duplicate',true)->assertJsonPath('requestId',$id);
  $this->assertSame(1,Lead::count());
  $payload['data']['name']='Different Customer';$this->sendLead($payload,$key)->assertStatus(409);
 }
 public function test_unauthenticated_intake_is_denied():void {
  $this->postJson('/api/v1/leads',$this->payload(),['Idempotency-Key'=>(string)Str::uuid(),
   'X-Mavvix-Actor'=>str_repeat('a',64)])->assertUnauthorized();
  $this->assertSame(0,Lead::count());
 }
 public function test_rate_limit_per_actor_and_retry_free():void {
  $payload=$this->payload();$key=(string)Str::uuid();
  $this->sendLead($payload,$key)->assertCreated();
  for($i=0;$i<4;$i++)$this->sendLead($payload,(string)Str::uuid())->assertCreated();
  $this->sendLead($payload,(string)Str::uuid())->assertStatus(429);
  $this->sendLead($payload,$key)->assertOk();
  $this->sendLead($payload,(string)Str::uuid(),'another-actor')->assertCreated();
  $this->assertSame(6,Lead::count());
 }
 public function test_invalid_payload_rejected():void {
  $this->sendLead(['type'=>'contact','data'=>['name'=>'x']],(string)Str::uuid())->assertUnprocessable();
  $this->assertSame(0,Lead::count());
 }
 public function test_optional_contact_fields_accept_empty_strings_and_null():void {
  $payload=$this->payload();
  $payload['data']+=['businessType'=>'','currentLink'=>'','budget'=>null,'contentReady'=>'','startTime'=>null,'preferredContact'=>''];
  $key=(string)Str::uuid();
  $first=$this->sendLead($payload,$key)->assertCreated();
  $this->sendLead($payload,$key)->assertOk()->assertJsonPath('requestId',$first->json('requestId'))->assertJsonPath('duplicate',true);
  $this->assertSame(1,Lead::count());
  foreach(['businessType','currentLink','budget','contentReady','startTime','preferredContact'] as $field)$this->assertNull(Lead::firstOrFail()->data[$field]);
 }
 public function test_optional_fields_still_reject_non_strings_and_oversize_values():void {
  $payload=$this->payload();$payload['data']['businessType']=['invalid'];
  $this->sendLead($payload,(string)Str::uuid())->assertUnprocessable()->assertJsonValidationErrors('data.businessType');
  $payload=$this->payload();$payload['data']['budget']=str_repeat('a',101);
  $this->sendLead($payload,(string)Str::uuid())->assertUnprocessable()->assertJsonValidationErrors('data.budget');
  $this->assertSame(0,Lead::count());
 }
 public function test_health_checks_database():void {$this->getJson('/api/v1/health')->assertOk()->assertJsonPath('ok',true);}
}
