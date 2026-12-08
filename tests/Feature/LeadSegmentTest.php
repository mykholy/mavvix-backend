<?php
namespace Tests\Feature;
use App\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;
class LeadSegmentTest extends TestCase {
 use RefreshDatabase;
 private const TOKEN='fixture-management-token-not-for-production';
 private function fixture(string $type,array $data,string $status='new'):Lead {
  return Lead::create(['id'=>'MV-'.Str::uuid(),'request_key'=>(string)Str::uuid(),'payload_hash'=>hash('sha256',json_encode($data)),'lead_type'=>$type,'data'=>$data,'source'=>'fixture','actor_hash'=>str_repeat('a',64),'status'=>$status]);
 }
 public function test_segments_and_authenticated_management_filters():void {
  config(['mavvix.management_token_sha256'=>hash('sha256',self::TOKEN)]);
  $customer=$this->fixture('contact',['requestedService'=>'Website'],'qualified');
  $legacy=$this->fixture('contact',['name'=>'Legacy']);
  $referral=$this->fixture('contact',['requestedService'=>Lead::REFERRAL_SERVICE]);
  $agency=$this->fixture('partner',['name'=>'Agency']);
  $this->assertSame('customer',$legacy->segment());
  $this->assertSame('referral',$referral->segment());
  $this->assertSame('agency',$agency->segment());
  $this->assertSame(2,Lead::query()->segment('customer')->count());
  $this->getJson('/api/v1/leads?kind=referral')->assertUnauthorized();
  $this->withToken(self::TOKEN)->getJson('/api/v1/leads?kind=referral')->assertOk()->assertJsonPath('total',1)->assertJsonPath('data.0.id',$referral->id);
  $this->withToken(self::TOKEN)->getJson('/api/v1/leads?kind=customer&status=qualified')->assertOk()->assertJsonPath('total',1)->assertJsonPath('data.0.id',$customer->id);
  $this->withToken(self::TOKEN)->getJson('/api/v1/leads?kind=agency')->assertOk()->assertJsonPath('total',1)->assertJsonPath('data.0.id',$agency->id);
  $this->withToken(self::TOKEN)->getJson('/api/v1/leads?kind=unknown')->assertUnprocessable();
  $this->withToken(self::TOKEN)->getJson('/api/v1/dashboard/overview')->assertOk()->assertJsonPath('byKind.customer',2)->assertJsonPath('byKind.referral',1)->assertJsonPath('byKind.agency',1);
 }
}
