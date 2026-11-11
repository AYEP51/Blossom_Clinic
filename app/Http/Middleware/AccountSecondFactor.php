<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class AccountSecondFactor {
 public function handle(Request $request,Closure $next) {
  $user=$request->user();
  if($user?->email_second_factor && $request->session()->get('second_factor_user')!==$user->id && !$request->routeIs('account.challenge*','logout'))return redirect()->route('account.challenge');
  return $next($request);
 }
}
