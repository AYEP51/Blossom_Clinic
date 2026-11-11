<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up(): void {
  // Retain invoice history and any real payment; only release unstarted bookings from the old payment gate.
  DB::transaction(function(){
   $ids=DB::table('appointments')->where('appointment_status','payment_required')->whereNotExists(fn($q)=>$q->selectRaw('1')->from('medical_records')->whereColumn('medical_records.appointment_id','appointments.id'))->whereExists(fn($q)=>$q->selectRaw('1')->from('clinic_queues')->whereColumn('clinic_queues.appointment_id','appointments.id')->where('queue_status','pending_payment'))->pluck('id');
   DB::table('appointments')->whereIn('id',$ids)->update(['appointment_status'=>'awaiting_qr_scan']);
   DB::table('clinic_queues')->whereIn('appointment_id',$ids)->update(['queue_status'=>'awaiting_scan']);
   DB::table('patient_qr_codes')->whereIn('appointment_id',$ids)->where('status','pending_payment')->update(['status'=>'active']);
   DB::table('payments')->whereIn('appointment_id',$ids)->where('payment_status','pending')->update(['expires_at'=>null]);
  });
 }
 public function down(): void { /* Clinical events must not be reverted after patients have proceeded. */ }
};
