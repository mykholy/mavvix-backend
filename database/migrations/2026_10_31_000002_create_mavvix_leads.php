<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('mavvix_leads',function(Blueprint $t){
   $t->string('id',39)->primary();
   $t->uuid('request_key')->unique();$t->char('payload_hash',64);
   $t->enum('lead_type',['contact','partner']);$t->json('data');
   $t->string('source',80)->default('mavvix.com');$t->char('actor_hash',64);
   $t->enum('status',['new','contacted','qualified','booked','won','lost'])->default('new')->index();
   $t->text('internal_notes')->nullable();$t->timestamps();$t->index(['created_at','id']);
  });
  Schema::create('lead_rate_limits',function(Blueprint $t){$t->string('key',120)->primary();$t->unsignedInteger('attempts')->default(0);$t->timestamp('expires_at')->nullable();});
  Schema::create('lead_activities',function(Blueprint $t){
   $t->id();$t->string('lead_id',39)->index();$t->string('action',40);
   $t->string('from_status',40)->nullable();$t->string('to_status',40)->nullable();
   $t->string('actor_type',20);$t->unsignedBigInteger('actor_id')->nullable();$t->timestamps();
   $t->foreign('lead_id')->references('id')->on('mavvix_leads')->cascadeOnDelete();
  });
 }
 public function down(): void {Schema::dropIfExists('lead_activities');Schema::dropIfExists('lead_rate_limits');Schema::dropIfExists('mavvix_leads');}
};
