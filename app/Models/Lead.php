<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Lead extends Model {
 public $incrementing=false;
 protected $keyType='string';
 protected $table='mavvix_leads';
 protected $fillable=['id','request_key','payload_hash','lead_type','data','source','actor_hash','status','internal_notes'];
 protected $hidden=['request_key','payload_hash','actor_hash'];
 protected function casts():array{return ['data'=>'array'];}
}
