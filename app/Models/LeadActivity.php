<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class LeadActivity extends Model {
 protected $fillable=['lead_id','action','from_status','to_status','actor_type','actor_id'];
}
