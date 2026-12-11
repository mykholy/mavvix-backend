<?php
namespace Tests\Feature;
use App\Filament\Resources\LeadResource\Pages\ListLeads;
use App\Filament\Resources\LeadResource\Pages\EditLead;
use App\Models\LeadActivity;
use App\Filament\Widgets\LeadStats;
use App\Models\Lead;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;
class FilamentLeadWorkspaceTest extends TestCase {
 use RefreshDatabase;
 private function fixture(string $type,string $name,?string $service,string $status='new'):Lead {
  return Lead::create(['id'=>'MV-'.Str::uuid(),'request_key'=>(string)Str::uuid(),'payload_hash'=>hash('sha256',$name),'lead_type'=>$type,'data'=>['name'=>$name,'requestedService'=>$service],'source'=>'fixture','actor_hash'=>hash('sha256',$name),'status'=>$status]);
 }
 public function test_admin_components_render_and_filter_real_fixture_segments():void {
  $admin=User::create(['name'=>'Fixture Admin','email'=>'fixture@example.test','password'=>'local-only-fixture-password','is_admin'=>true,'is_active'=>true]);
  $this->actingAs($admin);
  Filament::setCurrentPanel(Filament::getPanel('admin'));
  $customer=$this->fixture('contact','Fixture customer','Website','won');
  $referral=$this->fixture('contact','Fixture referral',Lead::REFERRAL_SERVICE,'won');
  $agency=$this->fixture('partner','Fixture agency',null);
  Livewire::test(LeadStats::class)->assertSee('عملاء الخدمات')->assertSee('مسوقون بالعمولة')->assertSee('شركاء الوكالات')->assertSee('ليست إيرادات محصلة');
  Livewire::test(ListLeads::class)->assertCanSeeTableRecords([$customer,$referral,$agency])
   ->filterTable('kind','referral')->assertCanSeeTableRecords([$referral])->assertCanNotSeeTableRecords([$customer,$agency])
   ->filterTable('kind','customer')->assertCanSeeTableRecords([$customer])->assertCanNotSeeTableRecords([$referral,$agency]);
 }
 public function test_detail_workspace_saves_follow_up_without_altering_original_agency_data():void {
  $admin=User::create(['name'=>'Fixture Admin','email'=>'detail@example.test','password'=>'local-only-fixture-password','is_admin'=>true,'is_active'=>true]);
  $this->actingAs($admin);
  Filament::setCurrentPanel(Filament::getPanel('admin'));
  $agency=$this->fixture('partner','Fixture agency',null);
  $original=['name'=>'Fixture agency','agency'=>'Fixture Studio','need'=>'Backend','model'=>'White label','timeline'=>'Next month','attribution'=>['utmCampaign'=>'fixture-campaign']];
  $agency->update(['data'=>$original]);
  Livewire::test(EditLead::class,['record'=>$agency->getRouteKey()])
   ->assertSee('03 · تفاصيل الوكالة')
   ->assertDontSee('03 · طلب المسوق بالعمولة')
   ->fillForm(['status'=>'qualified','internal_notes'=>'Synthetic follow-up'])
   ->call('save')->assertHasNoFormErrors();
  $agency->refresh();
  $this->assertSame($original,$agency->data);
  $this->assertSame('qualified',$agency->status);
  $this->assertSame('Synthetic follow-up',$agency->internal_notes);
  $this->assertTrue(LeadActivity::where('lead_id',$agency->id)->where('action','status_changed')->where('from_status','new')->where('to_status','qualified')->exists());
 }
 public function test_panel_access_requires_active_admin():void {
  $panel=Filament::getPanel('admin');
  $user=new User(['is_admin'=>false,'is_active'=>true]);
  $this->assertFalse($user->canAccessPanel($panel));
  $user->is_admin=true;$user->is_active=false;
  $this->assertFalse($user->canAccessPanel($panel));
  $user->is_active=true;
  $this->assertTrue($user->canAccessPanel($panel));
 }
}
