<?php
namespace App\Http\Controllers;
use App\Services\GoogleClinicMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
 public function document(Request $r,int $id) {
  abort_unless($r->user()->role==='admin',403);$row=DB::table('identity_reviews')->find($id);abort_unless($row,404);
  return response(Crypt::decryptString(Storage::disk('local')->get($row->document_path)))->header('Content-Type',$row->mime)->header('Cache-Control','private, no-store')->header('X-Content-Type-Options','nosniff');
 }
 public function review(Request $r,int $id) {
  abort_unless($r->user()->role==='admin',403);$v=$r->validate(['status'=>['required','in:verified,rejected'],'review_note'=>['required','string','max:500'],'original_checked'=>['accepted']]);
  $row=DB::table('identity_reviews')->find($id);abort_unless($row,404);abort_if($row->user_id===$r->user()->id,403);
  DB::table('identity_reviews')->where('id',$id)->update(['status'=>$v['status'],'review_note'=>$v['review_note'],'reviewer_id'=>$r->user()->id,'updated_at'=>now()]);return back()->with('status','Identity review saved.');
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
}
