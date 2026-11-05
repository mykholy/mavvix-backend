<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
class AuthenticateManagement {
 public function handle(Request $request,Closure $next):Response {
  $expected=(string)config('mavvix.management_token_sha256');
  $provided=(string)$request->bearerToken();
  if(!preg_match('/\A[a-f0-9]{64}\z/i',$expected) || strlen($provided)<32 || strlen($provided)>256 ||
      !hash_equals(strtolower($expected),hash('sha256',$provided))) {
   return response()->json(['ok'=>false,'error'=>'Unauthorized'],401,['Cache-Control'=>'no-store']);
  }
  return $next($request);
 }
}
