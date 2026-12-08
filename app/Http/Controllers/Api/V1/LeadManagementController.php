<?php
namespace App\Http\Controllers\Api\V1;
use App\Models\Lead;
use App\Models\LeadActivity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class LeadManagementController extends Controller {
 public function index(Request $request):JsonResponse {
  $valid=$request->validate([
   'status'=>['sometimes',Rule::in(['new','contacted','qualified','booked','won','lost'])],
   'kind'=>['sometimes',Rule::in(['customer','referral','agency'])],
   'page'=>'sometimes|integer|min:1|max:2000','per_page'=>'sometimes|integer|min:1|max:50'
  ]);
  $rows=Lead::query()->when(isset($valid['status']),fn($query)=>$query->where('status',$valid['status']))
   ->when(isset($valid['kind']),fn($query)=>$query->segment($valid['kind']))
   ->orderByDesc('created_at')->orderByDesc('id')->paginate((int)($valid['per_page']??25));
  return response()->json($rows,200,['Cache-Control'=>'private, no-store']);
 }
 public function show(string $id):JsonResponse {
  $lead=Lead::findOrFail($id);
  $activities=LeadActivity::where('lead_id',$id)->orderByDesc('id')->limit(100)->get();
  return response()->json(['lead'=>$lead,'activities'=>$activities],200,['Cache-Control'=>'private, no-store']);
 }
 public function updateStatus(Request $request,string $id):JsonResponse {
  $valid=$request->validate(['status'=>['required',Rule::in(['new','contacted','qualified','booked','won','lost'])],
      'internal_notes'=>'sometimes|nullable|string|max:3000']);
  $lead=DB::transaction(function()use($id,$valid){
   $lead=Lead::whereKey($id)->lockForUpdate()->firstOrFail();
   $previous=$lead->status;
   $lead->status=$valid['status'];
   if(array_key_exists('internal_notes',$valid))$lead->internal_notes=$valid['internal_notes'];
   $lead->save();
   if($previous!==$lead->status)LeadActivity::create([
    'lead_id'=>$id,'action'=>'status_changed','from_status'=>$previous,
    'to_status'=>$lead->status,'actor_type'=>'api'
   ]);
   return $lead;
  },3);
  return response()->json(['ok'=>true,'lead'=>$lead],200,['Cache-Control'=>'private, no-store']);
 }
 public function overview():JsonResponse {
  return response()->json([
   'ok'=>true,'total'=>Lead::count(),
   'last30Days'=>Lead::where('created_at','>=',now()->subDays(30))->count(),
   'byStatus'=>Lead::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total','status'),
   'byKind'=>collect(['customer','referral','agency'])->mapWithKeys(fn(string $kind)=>[$kind=>Lead::query()->segment($kind)->count()]),
   'byType'=>Lead::selectRaw('lead_type, count(*) as total')->groupBy('lead_type')->pluck('total','lead_type')
  ],200,['Cache-Control'=>'private, no-store']);
 }
}
