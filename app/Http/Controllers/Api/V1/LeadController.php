<?php
namespace App\Http\Controllers\Api\V1;
use App\Exceptions\LeadConflict;
use App\Exceptions\LeadThrottled;
use App\Services\LeadIngestor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
class LeadController extends Controller {
 public function store(Request $request,LeadIngestor $service):JsonResponse {
  if(strlen($request->getContent())>16384 || $request->filled('fax')) {
   return response()->json(['ok'=>false,'error'=>'Invalid request'],400);
  }
  $key=(string)$request->header('Idempotency-Key','');
  $actor=(string)$request->header('X-Mavvix-Actor','');
  if(!Str::isUuid($key) || !preg_match('/\A[a-f0-9]{64}\z/i',$actor)) {
   return response()->json(['ok'=>false,'error'=>'Invalid request identity'],422);
  }
  $type=$request->input('type');
  if(!in_array($type,['contact','partner'],true))return response()->json(['ok'=>false,'error'=>'Invalid lead type'],422);
  $rules=['data'=>'required|array','data.locale'=>'required|in:ar,en','data.name'=>'required|string|min:2|max:100',
          'data.attribution'=>'sometimes|array','data.attribution.landingPage'=>'sometimes|nullable|string|max:200',
          'data.attribution.referrer'=>'sometimes|nullable|string|max:500'];
  $extra=$type==='contact'?[
   'data.phone'=>'required|string|min:6|max:32','data.email'=>'sometimes|nullable|email|max:150',
   'data.requestedService'=>'required|string|min:2|max:140','data.description'=>'required|string|min:10|max:3000',
   'data.businessType'=>'sometimes|nullable|string|max:140','data.currentLink'=>'sometimes|nullable|string|max:300',
   'data.budget'=>'sometimes|nullable|string|max:100','data.contentReady'=>'sometimes|nullable|string|max:100',
   'data.startTime'=>'sometimes|nullable|string|max:100','data.preferredContact'=>'sometimes|nullable|string|max:100',
  ]:[
   'data.agency'=>'required|string|min:2|max:120','data.email'=>'required|email|max:150',
   'data.website'=>'sometimes|nullable|url|max:200','data.need'=>'required|string|min:2|max:160',
   'data.model'=>'required|string|min:2|max:160','data.timeline'=>'required|string|min:2|max:160',
   'data.brief'=>'required|string|min:20|max:3000','data.preferredChannel'=>'required|in:email,whatsapp',
  ];
  foreach(['utmSource','utmMedium','utmCampaign','utmContent','utmTerm'] as $field)$extra["data.attribution.$field"]='sometimes|nullable|string|max:120';
  $validated=Validator::make($request->all(),$rules+$extra)->validate();
  $allowed=$type==='contact'
   ? ['locale','name','phone','email','businessType','requestedService','currentLink','budget','contentReady','startTime','description','preferredContact','attribution']
   : ['locale','name','agency','email','website','need','model','timeline','brief','preferredChannel','attribution'];
  $validated['data']=array_intersect_key($validated['data'],array_flip($allowed));
  if(isset($validated['data']['attribution']) && is_array($validated['data']['attribution'])){
   $validated['data']['attribution']=array_intersect_key($validated['data']['attribution'],
    array_flip(['landingPage','referrer','utmSource','utmMedium','utmCampaign','utmContent','utmTerm']));
  }
  try {
   $result=$service->ingest($type,$validated['data'],$key,strtolower($actor));
   return response()->json(['ok'=>true,'requestId'=>$result['lead']->id,'duplicate'=>$result['duplicate']],
      $result['duplicate']?200:201,['Cache-Control'=>'private, no-store']);
  }catch(LeadConflict){
    return response()->json(['ok'=>false,'error'=>'Request key conflict'],409,['Cache-Control'=>'no-store']);
  }catch(LeadThrottled){
    return response()->json(['ok'=>false,'error'=>'Too many requests'],429,['Cache-Control'=>'no-store','Retry-After'=>'900']);
  }
 }
}
