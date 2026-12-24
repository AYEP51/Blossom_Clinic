<?php
namespace App\Http\Controllers;
use App\Services\GoogleClinicMail;
use App\Support\RouteIdCipher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
class AccountSettingsController extends Controller {
 public function index(Request $r,GoogleClinicMail $mail) {
  return view('account.settings',['mailReady'=>$mail->connected(),'identity'=>DB::table('identity_reviews')->where('user_id',$r->user()->id)->first(),'reviews'=>$r->user()->role==='admin'?DB::table('identity_reviews')->join('users','users.id','=','identity_reviews.user_id')->select('identity_reviews.*','users.name')->orderBy('identity_reviews.id')->get():collect()]);
 }
 public function preferences(Request $r,GoogleClinicMail $mail) {
  $r->validate(['current_password'=>['required','current_password'],'email_second_factor'=>['required','in:0,1']]);
  if($r->boolean('email_second_factor') && (!$mail->connected() || !$r->user()->email_verified_at)) return back()->withErrors(['security'=>'Verify your email and connect the clinic mail sender before enabling secondary verification.']);
  DB::table('users')->where('id',$r->user()->id)->update(['email_updates'=>false,'email_second_factor'=>$r->boolean('email_second_factor')]);
  return back()->with('status','Account preferences saved.');
 }
 public function identity(Request $r) {
  $r->validate(['identity_document'=>['required','image','mimes:jpg,jpeg,png','max:5120','dimensions:min_width=400,min_height=250,max_width=6000,max_height=6000'],'consent'=>['accepted']]);
  $file=$r->file('identity_document');$path='private/identity/'.Str::uuid().'.enc';Storage::disk('local')->put($path,Crypt::encryptString(file_get_contents($file->getRealPath())));
  $old=DB::table('identity_reviews')->where('user_id',$r->user()->id)->first();
  DB::table('identity_reviews')->updateOrInsert(['user_id'=>$r->user()->id],['document_path'=>$path,'mime'=>$file->getMimeType(),'status'=>'pending','review_note'=>null,'reviewer_id'=>null,'created_at'=>now(),'updated_at'=>now()]);
  if($old) Storage::disk('local')->delete($old->document_path);
  return back()->with('status','Document received for clinic review. Bring your original ID to the clinic.');
 }
 public function document(Request $r, string $id) {
  abort_unless($r->user()->role==='admin',403);
  $resolvedId = RouteIdCipher::decode('identity_doc', $id);
  abort_unless($resolvedId !== null, 404);
  $row=DB::table('identity_reviews')->find($resolvedId);abort_unless($row,404);
  return response(Crypt::decryptString(Storage::disk('local')->get($row->document_path)))->header('Content-Type',$row->mime)->header('Cache-Control','private, no-store')->header('X-Content-Type-Options','nosniff');
 }
 public function review(Request $r, string $id) {
  abort_unless($r->user()->role==='admin',403);$v=$r->validate(['status'=>['required','in:verified,rejected'],'review_note'=>['required','string','max:500'],'original_checked'=>['accepted']]);
  $resolvedId = RouteIdCipher::decode('identity_doc', $id);
  abort_unless($resolvedId !== null, 404);
  $row=DB::table('identity_reviews')->find($resolvedId);abort_unless($row,404);abort_if($row->user_id===$r->user()->id,403);
  DB::table('identity_reviews')->where('id',$resolvedId)->update(['status'=>$v['status'],'review_note'=>$v['review_note'],'reviewer_id'=>$r->user()->id,'updated_at'=>now()]);return back()->with('status','Identity review saved.');
 }
 public function connect(Request $r,GoogleClinicMail $mail) {
  abort_unless($r->user()->role==='admin',403);$state=Str::random(48);$r->session()->put('gmail_sender_state',$state);$c=$mail->client();$c->setState($state);return redirect()->away($c->createAuthUrl());
 }
 public function callback(Request $r,GoogleClinicMail $mail) {
  abort_unless($r->user()->role==='admin',403);$state=$r->session()->pull('gmail_sender_state');abort_unless($state && hash_equals($state,(string)$r->state),403);
  $token=$mail->client()->fetchAccessTokenWithAuthCode((string)$r->code);if(empty($token['refresh_token']) || isset($token['error']))return redirect()->route('account.settings')->withErrors(['gmail'=>'Google consent was not completed. Try connecting again.']);
  $mail->save($token);return redirect()->route('account.settings')->with('status','Clinic Gmail sender connected.');
 }
 public function challenge(Request $r, GoogleClinicMail $mail) {
  return view('account.challenge',[
   'mailReady'=>$mail->connected(),
   'requiresSecondFactor'=>$r->user()->email_second_factor && $r->session()->get('second_factor_user')!==$r->user()->id,
  ]);
 }
 public function sendCode(Request $r,GoogleClinicMail $mail) {
  $code=(string)random_int(100000,999999);
  try {$mail->send($r->user()->email,'Blossom Clinic verification code',"Your verification code is {$code}. It expires in 10 minutes.");} catch(\Throwable $e){return back()->withErrors(['email'=>'Email delivery is unavailable. Ask the clinic administrator to connect Gmail.']);}
  $r->session()->put('account_code',['hash'=>Hash::make($code),'expires'=>time()+600,'attempts'=>0,'user'=>$r->user()->id]);return back()->with('status','Verification code sent to '.$r->user()->email.'.');
 }
 public function verifyCode(Request $r) {
  $r->validate(['code'=>['required','digits:6']]);$data=$r->session()->get('account_code');
  if(!$data || $data['expires']<time() || $data['user']!==$r->user()->id || $data['attempts']>=5)return back()->withErrors(['code'=>'Code expired. Request another code.']);
  $data['attempts']++;$r->session()->put('account_code',$data);
  if(!Hash::check($r->code,$data['hash']))return back()->withErrors(['code'=>'Incorrect code.']);
  $r->user()->forceFill(['email_verified_at'=>now()])->save();$r->session()->forget('account_code');$r->session()->put('second_factor_user',$r->user()->id);return redirect()->route('account.settings')->with('status','Email verified.');
 }

 public function requestPasswordChangeCode(Request $request, GoogleClinicMail $mail)
 {
  if ($request->user()->google_id) {
   return back()->withErrors(['password' => 'This account uses Google sign-in. Manage your password in your Google Account.']);
  }

  $validated = $request->validate([
   'current_password' => ['required', 'current_password'],
   'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()->symbols()],
  ]);

  $code = (string) random_int(100000, 999999);
  $deliveredByMail = false;
  try {
   $mail->send(
    $request->user()->email,
    'Blossom Clinic Password Verification Code',
    "Your Blossom Clinic password change verification code is {$code}. It expires in 10 minutes."
   );
   $deliveredByMail = true;
  } catch (\Throwable $e) {
   // Fall back cleanly to on-screen clinic session notice when Gmail sender is disconnected locally.
  }

  $allowDemoFallback = app()->environment(['local', 'testing']) || config('deployment.mode') === 'fyp';
  if (! $deliveredByMail && ! $allowDemoFallback) {
   return back()->withErrors(['password' => 'Email delivery is unavailable. Please contact the clinic administrator.']);
  }

  session([
   'pending_pw_change_' . $request->user()->id => [
    'code_hash' => Hash::make($code),
    'new_password_hash' => Hash::make($validated['password']),
    'expires' => time() + 600,
    'attempts' => 0,
   ],
  ]);

  $status = $deliveredByMail
   ? 'Verification code sent to ' . $request->user()->email . '. Enter the 6-digit code below to save your new password.'
   : 'Verification code generated for ' . $request->user()->email . '. Enter code ' . $code . ' below to save your new password.';

  return back()->with('status', $status)->with('pw_change_demo_code', $deliveredByMail ? null : $code);
 }

 public function confirmPasswordChangeCode(Request $request)
 {
  $validated = $request->validate([
   'verification_code' => ['required', 'digits:6'],
  ]);

  $key = 'pending_pw_change_' . $request->user()->id;
  $pending = session($key);
  if (! $pending || ($pending['expires'] ?? 0) < time() || ($pending['attempts'] ?? 0) >= 5) {
   session()->forget($key);
   return back()->withErrors(['verification_code' => 'Verification code expired. Please verify your current password and request a new code.']);
  }

  $pending['attempts'] = ($pending['attempts'] ?? 0) + 1;
  session([$key => $pending]);

  if (! Hash::check($validated['verification_code'], $pending['code_hash'])) {
   return back()->withErrors(['verification_code' => 'Incorrect 6-digit verification code.']);
  }

  $request->user()->forceFill([
   'password' => $pending['new_password_hash'],
   'remember_token' => Str::random(60),
  ])->save();
  session()->forget($key);
  $request->session()->regenerate();

  return back()->with('status', 'Password verified and updated successfully.');
 }

 public function requestInlineForgotCode(Request $request, GoogleClinicMail $mail)
 {
  $user = $request->user();
  if ($user->google_id) {
   return back()->withErrors(['password' => 'Google sign-in accounts manage passwords through Google.']);
  }

  $code = (string) random_int(100000, 999999);
  $deliveredByMail = false;
  try {
   $mail->send(
    $user->email,
    'Blossom Clinic Password Reset Code',
    "Your password reset code is {$code}. It expires in 15 minutes."
   );
   $deliveredByMail = true;
  } catch (\Throwable $e) {
   // Fall back cleanly when clinic Gmail is unavailable locally/FYP.
  }

  $allowDemoFallback = app()->environment(['local', 'testing']) || config('deployment.mode') === 'fyp';
  if (! $deliveredByMail && ! $allowDemoFallback) {
   DB::table('password_reset_tokens')->where('email', $user->email)->delete();
   return back()->withErrors(['password' => 'Email delivery is unavailable. Please contact the clinic administrator.']);
  }

  DB::table('password_reset_tokens')->updateOrInsert(
   ['email' => $user->email],
   ['token' => Hash::make($code), 'created_at' => now()]
  );

  session([
   'inline_forgot_open_' . $user->id => true,
   'inline_forgot_attempts_' . $user->id => 0,
  ]);
  $status = $deliveredByMail
   ? 'Reset code sent to ' . $user->email . '. Enter it below with your new password.'
   : 'Reset code generated for ' . $user->email . ' (Demo code: ' . $code . '). Enter it below with your new password.';

  return back()->with('status', $status)->with('inline_forgot_demo_code', $deliveredByMail ? null : $code);
 }

 public function completeInlineForgotPassword(Request $request)
 {
  $user = $request->user();
  $validated = $request->validate([
   'reset_code' => ['required', 'digits:6'],
   'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()->symbols()],
  ]);

  $attemptsKey = 'inline_forgot_attempts_' . $user->id;
  $attempts = (int) session($attemptsKey, 0);
  $reset = DB::table('password_reset_tokens')->where('email', $user->email)->first();

  if ($attempts >= 5 || ! $reset || \Carbon\Carbon::parse($reset->created_at)->addMinutes(15)->isPast()) {
   DB::table('password_reset_tokens')->where('email', $user->email)->delete();
   session()->forget($attemptsKey);
   session(['inline_forgot_open_' . $user->id => true]);
   return back()->withErrors(['reset_code' => 'Reset code expired or exceeded attempts. Request a fresh code above.']);
  }

  if (! Hash::check($validated['reset_code'], $reset->token)) {
   $attempts++;
   session([$attemptsKey => $attempts, 'inline_forgot_open_' . $user->id => true]);
   if ($attempts >= 5) {
    DB::table('password_reset_tokens')->where('email', $user->email)->delete();
   }
   return back()->withErrors(['reset_code' => 'Invalid or expired reset code. Request a fresh code above.']);
  }

  $user->forceFill([
   'password' => Hash::make($validated['password']),
   'remember_token' => Str::random(60),
  ])->save();
  DB::table('password_reset_tokens')->where('email', $user->email)->delete();
  session()->forget(['inline_forgot_open_' . $user->id, $attemptsKey]);
  $request->session()->regenerate();

  return back()->with('status', 'Password reset successfully via verification code.');
 }
}
