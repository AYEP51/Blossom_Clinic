<?php
namespace Tests\Unit;
use PHPUnit\Framework\TestCase;
use App\Support\BillplzSignature;
class BillplzSignatureTest extends TestCase {
 public function test_signed_payment_payload_and_tampering(): void {
  $data=['id'=>'bill123','paid'=>'true','amount'=>'8000','paid_amount'=>'8000'];
  $items=[];foreach($data as $key=>$value)$items[]=$key.$value;usort($items,'strcasecmp');
  $data['x_signature']=hash_hmac('sha256',implode('|',$items),'test-secret');
  $this->assertTrue(BillplzSignature::valid($data,'test-secret'));
  $data['paid_amount']='100';
  $this->assertFalse(BillplzSignature::valid($data,'test-secret'));
  $this->assertFalse(BillplzSignature::valid($data,''));
 }
}
