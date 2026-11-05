<?php
namespace App\Filament\Resources\LeadResource\Pages;
use App\Filament\Resources\LeadResource;
use App\Models\LeadActivity;
use Filament\Resources\Pages\EditRecord;
class EditLead extends EditRecord {
 protected static string $resource=LeadResource::class;
 private ?string $previousStatus=null;
 protected function beforeSave():void {$this->previousStatus=$this->record->status;}
 protected function afterSave():void {
  if($this->previousStatus!==$this->record->status){
   LeadActivity::create(['lead_id'=>$this->record->id,'action'=>'status_changed',
      'from_status'=>$this->previousStatus,'to_status'=>$this->record->status,
      'actor_type'=>'admin','actor_id'=>auth()->id()]);
  }
 }
}
