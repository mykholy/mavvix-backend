<?php
namespace Tests\Feature;
use App\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;
class ManagementApiTest extends TestCase {
 use RefreshDatabase;
 private const TOKEN='independent-admin-api-fixture-secret-at-least-32-characters';
 protected function setUp():void {parent::setUp();config(['mavvix.management_token_sha256'=>hash('sha256',self::TOKEN)]);}
 private function createLead():Lead {return Lead::create([
  'id'=>'MV-'.Str::uuid(),'request_key'=>(string)Str::uuid(),
  'payload_hash'=>hash('sha256','fixture'),'lead_type'=>'contact',
  'data'=>['locale'=>'ar','name'=>'Fixture Client'],'source'=>'fixture',
  'actor_hash'=>hash('sha256','fixture-actor'),'status'=>'new'
 ]);}
 public function test_management_requires_different_token():void {
  $this->getJson('/api/v1/leads')->assertUnauthorized();
  $this->withToken('wrong')->getJson('/api/v1/dashboard/overview')->assertUnauthorized();
 }
 public function test_list_show_update_activity_and_dashboard():void {
  $lead=$this->createLead();
  $this->withToken(self::TOKEN)->getJson('/api/v1/leads')->assertOk()->assertJsonPath('total',1);
  $this->withToken(self::TOKEN)->getJson('/api/v1/leads/'.$lead->id)->assertOk()->assertJsonPath('lead.id',$lead->id);
  $this->withToken(self::TOKEN)->patchJson('/api/v1/leads/'.$lead->id.'/status',['status'=>'qualified'])
      ->assertOk()->assertJsonPath('lead.status','qualified');
  $this->assertDatabaseHas('lead_activities',['lead_id'=>$lead->id,'action'=>'status_changed',
    'from_status'=>'new','to_status'=>'qualified']);
  $this->withToken(self::TOKEN)->getJson('/api/v1/dashboard/overview')->assertOk()->assertJsonPath('byStatus.qualified',1);
 }
}
