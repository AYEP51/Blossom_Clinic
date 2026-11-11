<?php
namespace App\Services;
use Google\Client;
use Google\Service\Gmail;
use Google\Service\Gmail\Message;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Mime\Email;
class GoogleClinicMail
{
 public function client(): Client {
  $c=new Client(); $c->setClientId(config('services.gmail.client_id')); $c->setClientSecret(config('services.gmail.client_secret')); $c->setRedirectUri(config('services.gmail.redirect')); $c->addScope(Gmail::GMAIL_SEND); $c->setAccessType('offline'); $c->setPrompt('consent'); return $c;
 }
 public function connected(): bool { return Storage::disk('local')->exists('private/gmail-sender.enc'); }
 public function save(array $token): void { Storage::disk('local')->put('private/gmail-sender.enc',Crypt::encryptString(json_encode($token))); }
 public function send(string $to,string $subject,string $body): void {
  if(!$this->connected()) throw new \RuntimeException('Connect the clinic Gmail sender in Account settings first.');
  $c=$this->client(); $token=json_decode(Crypt::decryptString(Storage::disk('local')->get('private/gmail-sender.enc')),true); $c->setAccessToken($token);
  if($c->isAccessTokenExpired()) { $fresh=$c->fetchAccessTokenWithRefreshToken($token['refresh_token']??''); if(isset($fresh['error'])) throw new \RuntimeException('Reconnect the clinic Gmail sender.'); $this->save(array_merge($token,$fresh)); }
  $email=(new Email())->from(config('services.gmail.from'))->to($to)->subject($subject)->text($body);
  $message=new Message();$message->setRaw(rtrim(strtr(base64_encode($email->toString()),'+/','-_'),'=')); (new Gmail($c))->users_messages->send('me',$message);
 }
}
