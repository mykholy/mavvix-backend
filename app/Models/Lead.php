<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
class Lead extends Model {
 public $incrementing=false;
 protected $keyType='string';
 protected $table='mavvix_leads';
 protected $fillable=['id','request_key','payload_hash','lead_type','data','source','actor_hash','status','internal_notes'];
 protected $hidden=['request_key','payload_hash','actor_hash'];
 public const REFERRAL_SERVICE='Referral partner application';
 public function segment():string {
  if($this->lead_type==='partner')return 'agency';
  return ($this->data['requestedService']??null)===self::REFERRAL_SERVICE?'referral':'customer';
 }
 public function scopeSegment(Builder $query,string $kind):Builder {
  return match($kind){
   'agency'=>$query->where('lead_type','partner'),
   'referral'=>$query->where('lead_type','contact')->where('data->requestedService',self::REFERRAL_SERVICE),
   'customer'=>$query->where('lead_type','contact')->where(fn(Builder $q)=>$q->whereNull('data->requestedService')->orWhere('data->requestedService','!=',self::REFERRAL_SERVICE)),
   default=>$query->whereRaw('1 = 0'),
  };
 }
 protected function casts():array{return ['data'=>'array'];}
}
