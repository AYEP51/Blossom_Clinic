<?php
namespace Tests\Feature;
use Tests\TestCase;
use App\Models\User;
use App\Models\Appointment;
use App\Models\Doctor;
class PostConsultationFlowTest extends TestCase {
 public function test_today_only_qr_arrivals_and_patients_ahead_update_when_doctor_calls_next(): void {
  $this->travelTo(\Carbon\Carbon::parse('2031-02-05 08:00:00'));
  config(['services.clinic_scanner.token'=>'test-scanner']);
  $doctorUser=User::factory()->create(['role'=>'doctor','password'=>'Test-login@123']);
  $doctorUser->doctor()->create(['doctor_name'=>'Dr Queue','specialization'=>'General','phone_number'=>'0123456789','email'=>$doctorUser->email,'room'=>'Room 2']);
  $bookings=[];
  foreach (['09:00','09:30'] as $slot) {
   $user=User::factory()->create(['role'=>'patient','password'=>'Test-login@123']);
   $user->patient()->create(['patient_name'=>'Queue Test Patient','ic_number'=>'TEST'.random_int(100000,999999),'phone_number'=>'0123456789','email'=>$user->email,'gender'=>'Other']);
   $this->actingAs($user)->post(route('patient.appointments.store'),['appointment_time'=>$slot,'symptom_details'=>['Fever']])->assertRedirect();
   $bookings[]=$user->patient->appointments()->latest('id')->firstOrFail();
  }
  [$first,$second]=$bookings;
  $this->assertMatchesRegularExpression('/^BC-[A-Z0-9]{24}$/',$second->qrCode->qr_code);
  $old=Appointment::create(['patient_id'=>$first->patient_id,'appointment_date'=>today()->subDay(),'appointment_time'=>'08:30','appointment_status'=>'completed','symptom_details'=>['Fever'],'reason'=>'Old visit']);
  $old->queue()->create(['queue_number'=>'A 099','queue_status'=>'completed','check_in_time'=>now()->subDay(),'room'=>'Room 2']);
  $staff=User::factory()->create(['role'=>'staff','password'=>'Test-login@123']);
  $this->actingAs($staff)->post(route('staff.station.camera.start'))->assertOk();
  foreach ($bookings as $index=>$booking) {
   if ($index) {
    $this->post(route('staff.station.reset'))->assertOk();
    $this->post(route('staff.station.camera.start'))->assertOk();
   }
   $this->postJson('/api/clinic/check-in',['qr_code'=>$booking->qrCode->qr_code,'station_id'=>1],['X-Clinic-Scanner-Key'=>'test-scanner'])->assertOk();
  }
  $this->actingAs($second->patient->user)->get(route('patient.queue.live',$second))
   ->assertOk()->assertJsonPath('checked_in_today',2)->assertJsonPath('waiting_ahead',1)->assertJsonPath('patients_ahead',1);
  $this->get(route('patient.dashboard'))->assertOk()->assertSee('Current visit stage')->assertDontSee('QR check-ins today')->assertDontSee('Upcoming Appointment');
  $this->get(route('patient.queue.status',$second))->assertOk()->assertSee('Before your turn');
  $this->actingAs($doctorUser)->post(route('doctor.queue.call-next'))->assertRedirect();
  $this->actingAs($second->patient->user)->get(route('patient.queue.live',$second))
   ->assertOk()->assertJsonPath('checked_in_today',2)->assertJsonPath('waiting_ahead',0)
   ->assertJsonPath('patients_ahead',1)->assertJsonPath('now_serving',$first->queue->fresh()->queue_number);
  $this->travelTo(\Carbon\Carbon::parse('2031-02-06 08:00:00'));
  $this->getJson('/api/clinic/station/status',['X-Clinic-Scanner-Key'=>'test-scanner'])->assertOk()->assertJsonPath('status','ready');
  $this->assertNull(\Illuminate\Support\Facades\DB::table('iot_stations')->where('id',1)->value('appointment_id'));
  $this->travelBack();
 }
 public function test_admin_creates_staff_login_with_limited_dashboard(): void {
  $admin=User::factory()->create(['role'=>'admin','password'=>'Test-login@123']);
  $this->actingAs($admin)->post(route('admin.staff.store'),[
   'name'=>'Reception Staff','email'=>'staff'.random_int(10000,99999).'@gmail.com',
   'password'=>'StaffAccess@2026','password_confirmation'=>'StaffAccess@2026','avatar_choice'=>3,
  ])->assertRedirect();
  $staff=User::where('role','staff')->where('name','Reception Staff')->firstOrFail();
  $this->post(route('logout'))->assertRedirect();
  $this->post(route('login.store'),['email'=>$staff->email,'password'=>'StaffAccess@2026'])->assertRedirect(route('staff.dashboard'));
  $this->get(route('staff.dashboard'))->assertOk()->assertSee('Show live camera',false);
  $this->get(route('admin.payments.index'))->assertRedirect(route('staff.dashboard'));
  $this->assertSame('images/avatars/bloom-3.svg',$staff->fresh()->avatar);
  $this->put(route('staff.profile.update'),['name'=>'Reception Staff','avatar_choice'=>5])->assertRedirect();
  $this->assertSame('images/avatars/bloom-5.svg',$staff->fresh()->avatar);
  $this->actingAs($admin)->get(route('admin.staff.edit',$staff))->assertOk();
  $this->put(route('admin.staff.update',$staff),['name'=>'Updated Staff','email'=>$staff->email,'avatar_choice'=>4])->assertRedirect(route('admin.staff.index'));
  $this->assertSame('images/avatars/bloom-4.svg',$staff->fresh()->avatar);
  $this->delete(route('admin.staff.destroy',$staff))->assertRedirect();
  $this->assertDatabaseMissing('users',['id'=>$staff->id]);
 }
 public function test_staff_station_saves_height_without_future_load_cell(): void {
  // Exercise the entire station journey without the pauses of a physical visit.
  $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
  $this->travelTo(\Carbon\Carbon::parse('2031-02-05 08:00:00'));
  config(['services.clinic_scanner.token'=>'test-scanner']);
  $patient=User::factory()->create(['role'=>'patient','password'=>'Test-login@123']);
  $patient->patient()->create(['patient_name'=>'Height Only Patient','ic_number'=>'TEST'.random_int(100000,999999),'phone_number'=>'0123456789','email'=>$patient->email,'gender'=>'Other']);
  $this->actingAs($patient)->post(route('patient.appointments.store'),['appointment_time'=>'09:00','symptom_details'=>['Fever']])->assertRedirect();
  $appointment=$patient->patient->appointments()->latest('id')->firstOrFail();
  $staff=User::factory()->create(['role'=>'staff','password'=>'Test-login@123']);
  $this->actingAs($staff)->post(route('staff.station.camera.start'))->assertOk();
  $this->postJson('/api/clinic/check-in',['qr_code'=>$appointment->qrCode->qr_code,'station_id'=>1],['X-Clinic-Scanner-Key'=>'test-scanner'])->assertOk();
  $this->postJson('/api/clinic/vitals',['qr_code'=>$appointment->qrCode->qr_code,'station_id'=>1,'height_cm'=>168.4],['X-Clinic-Scanner-Key'=>'test-scanner'])->assertStatus(409);
  $this->postJson('/api/clinic/station/replay-measurement',[
   'qr_code'=>'BC-NOT-THE-PATIENT','station_id'=>1,
  ],['X-Clinic-Scanner-Key'=>'test-scanner'])->assertStatus(409);
  $queueNumber = $appointment->queue()->firstOrFail()->queue_number;
  $this->get(route('staff.station.status'))->assertJsonPath('sensor_active',false);
  $this->post(route('staff.station.reset'))->assertOk();
  $this->postJson(route('staff.station.resume'),['appointment_id'=>$appointment->id])->assertOk();
  $this->get(route('staff.station.status'))->assertJsonPath('status','scanned')->assertJsonPath('sensor_active',false);
  $this->assertSame($queueNumber,$appointment->queue()->firstOrFail()->queue_number);
  $this->postJson('/api/clinic/station/heartbeat',['camera'=>true,'sensor'=>true,'height_calibrated'=>true,'weight_connected'=>false,'weight_calibrated'=>false,'live_height_cm'=>168.4],['X-Clinic-Scanner-Key'=>'test-scanner'])->assertOk();
  $this->postJson('/api/clinic/station/replay-measurement',[
   'qr_code'=>$appointment->qrCode->qr_code,'station_id'=>1,
  ],['X-Clinic-Scanner-Key'=>'test-scanner'])->assertOk();
  // A second scan of an already-used QR is rejected (one-time use) and never issues another queue.
  $this->postJson('/api/clinic/check-in',['qr_code'=>$appointment->qrCode->qr_code,'station_id'=>1],['X-Clinic-Scanner-Key'=>'test-scanner'])->assertStatus(409)->assertJsonPath('already_used',true)->assertJsonPath('message','This QR code has already been scanned and is no longer valid. Please book the next available slot.');
  $this->assertSame(1,$appointment->queue()->count());
  $this->get(route('staff.station.status'))->assertJsonPath('sensor_active',true)->assertJsonPath('height_calibrated',true)->assertJsonPath('weight_connected',false);
  $this->postJson('/api/clinic/vitals',['qr_code'=>$appointment->qrCode->qr_code,'station_id'=>1,'height_cm'=>168.4],['X-Clinic-Scanner-Key'=>'test-scanner'])->assertOk()->assertJsonPath('bmi',null);
  $this->assertEquals(168.4,$appointment->fresh()->height_cm);
  $this->assertNull($appointment->fresh()->weight_kg);
  $this->assertNull($appointment->fresh()->bmi);
  $this->get(route('staff.station.status'))->assertOk()->assertJsonPath('status','done');
  $this->postJson(route('staff.station.resume'),['appointment_id'=>$appointment->id])->assertStatus(409);
  $this->get(route('clinic.vitals.latest'))->assertRedirect(route('staff.dashboard'));
  $this->actingAs($patient)->get(route('clinic.vitals.latest'))->assertOk()->assertJsonPath('appointment.height_cm',168.4)->assertJsonPath('appointment.bmi',null);
  $this->travelBack();
 }
 public function test_automatic_camera_checks_in_a_real_booking_and_labels_scaled_height_in_patient_record(): void {
  $this->travelTo(\Carbon\Carbon::parse('2031-02-05 08:00:00'));
  config(['services.clinic_scanner.token'=>'test-scanner']);
  $patient=User::factory()->create(['role'=>'patient','password'=>'Test-login@123']);
  $patient->patient()->create(['patient_name'=>'Prototype Test Patient','ic_number'=>'TEST'.random_int(100000,999999),'phone_number'=>'0123456789','email'=>$patient->email,'gender'=>'Other']);
  $this->actingAs($patient)->post(route('patient.appointments.store'),['appointment_time'=>'09:30','symptom_details'=>['Fever']])->assertRedirect();
  $appointment=$patient->patient->appointments()->latest('id')->firstOrFail();
  $headers=['X-Clinic-Scanner-Key'=>'test-scanner'];
  // A valid authenticated scanner still checks in when the staff preview is hidden.
  $this->assertFalse((bool) \Illuminate\Support\Facades\DB::table('iot_stations')->where('id',1)->value('camera_active'));
  $this->postJson('/api/clinic/check-in',['qr_code'=>'TNG-BANK-PAYMENT','station_id'=>1],$headers)->assertNotFound();
  $this->postJson('/api/clinic/check-in',['qr_code'=>$appointment->qrCode->qr_code,'station_id'=>1],$headers)->assertOk();
  $this->postJson('/api/clinic/station/heartbeat',[
   'camera'=>true,'sensor'=>true,'height_calibrated'=>true,'height_prototype_mode'=>true,
   'live_height_cm'=>10.0,'qr_visible'=>false,
  ],$headers)->assertOk();
  $staff=User::factory()->create(['role'=>'staff','password'=>'Test-login@123']);
  $stationStatus = $this->actingAs($staff)->get(route('staff.station.status'));
  $stationStatus->assertOk()->assertJsonPath('height_prototype_mode',true);
  $this->assertEquals(10.0, $stationStatus->json('live_height_cm'));
  $stationStatus->assertJsonPath('prototype_demo_height_cm', 175);
  $this->post(route('staff.station.activate'))->assertOk();
  $this->actingAs($patient)->get(route('clinic.vitals.latest'))->assertOk()
   ->assertJsonPath('appointment.prototype_demo_height_cm', 175)
   ->assertJsonPath('appointment.height_cm', null)
   ->assertJsonPath('appointment.bmi', null);
  $doctorUser=User::factory()->create(['role'=>'doctor','password'=>'Test-login@123']);
  $doctor=$doctorUser->doctor()->create(['doctor_name'=>'Dr Prototype','specialization'=>'General','phone_number'=>'0123456789','email'=>$doctorUser->email,'room'=>'Room 3']);
  $appointment->update(['doctor_id'=>$doctor->id]);
  $this->actingAs($doctorUser)->get(route('clinic.vitals.latest'))->assertOk()
   ->assertJsonPath('appointment.prototype_demo_height_cm', 175)
   ->assertJsonPath('appointment.height_cm', null);
  $this->getJson(route('clinic.vitals.latest',['visit'=>$appointment->getRouteKey()]))
   ->assertOk()->assertJsonPath('appointment.id',$appointment->id);
  $this->getJson(route('clinic.vitals.latest',['visit'=>\App\Support\RouteIdCipher::encode('appointments',$appointment->id+999)]))
   ->assertOk()->assertJsonPath('appointment',null);
  $otherDoctor=User::factory()->create(['role'=>'doctor','password'=>'Test-login@123']);
  $otherDoctor->doctor()->create(['doctor_name'=>'Other Doctor','specialization'=>'General','phone_number'=>'0123456789','email'=>$otherDoctor->email,'room'=>'Room 4']);
  $this->actingAs($otherDoctor)->getJson(route('clinic.vitals.latest',['visit'=>$appointment->getRouteKey()]))
   ->assertOk()->assertJsonPath('appointment',null);
  $admin=User::factory()->create(['role'=>'admin','password'=>'Test-login@123']);
  $this->actingAs($admin)->get(route('clinic.vitals.latest'))->assertOk()
   ->assertJsonPath('appointment.prototype_demo_height_cm', 175)
   ->assertJsonPath('appointment.bmi', null);
  $this->postJson('/api/clinic/vitals',[
   'qr_code'=>$appointment->qrCode->qr_code,'station_id'=>1,'height_cm'=>120,
  ],$headers)->assertStatus(409);
  $this->assertNull($appointment->fresh()->height_cm);
  $this->postJson('/api/clinic/prototype-height',[
   'qr_code'=>$appointment->qrCode->qr_code,'station_id'=>1,'object_height_cm'=>10,
  ],$headers)->assertOk()->assertJsonPath('prototype_demo_height_cm',175)
   ->assertJsonPath('height_cm',175)->assertJsonPath('height_source','prototype_scaled');
  $appointment->refresh();
  $this->assertEquals(10,$appointment->prototype_object_height_cm);
  $this->assertEquals(175,$appointment->prototype_demo_height_cm);
  $this->assertEquals(175,$appointment->height_cm);
  $this->assertEquals('prototype_scaled',$appointment->height_source);
  $this->assertNotNull($appointment->vitals_recorded_at);
  $this->assertNull($appointment->bmi);
  $this->actingAs($patient)->get(route('clinic.vitals.latest'))->assertOk()
   ->assertJsonPath('appointment.prototype_demo_height_cm',175)
   ->assertJsonPath('appointment.height_cm',175)
   ->assertJsonPath('appointment.height_source','prototype_scaled');
  $this->postJson('/api/clinic/prototype-height',[
   'qr_code'=>$appointment->qrCode->qr_code,'station_id'=>1,'object_height_cm'=>10,
  ],$headers)->assertStatus(409);
  $this->travelBack();
 }
 public function test_booking_qr_consultation_invoice_and_settlement(): void {
  // This scripted end-to-end flow sends many requests without human pauses.
  $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
  $this->travelTo(\Carbon\Carbon::parse('2031-02-04 08:00:00'));
  config(['services.clinic_scanner.token'=>'test-scanner']);
  $user=User::factory()->create(['password'=>'Test-login@123','role'=>'patient']);
  $user->patient()->create(['patient_name'=>'Case Search Patient','ic_number'=>'TEST'.random_int(100000,999999),'phone_number'=>'0123456789','email'=>$user->email,'gender'=>'Other']);
  $doctorUser=User::factory()->create(['password'=>'Test-login@123','role'=>'doctor']);
  $doctor=$doctorUser->doctor()->create(['doctor_name'=>'Dr Test','specialization'=>'General','phone_number'=>'0123456789','email'=>$doctorUser->email,'room'=>'Room 9']);
  $admin=User::factory()->create(['password'=>'Test-login@123','role'=>'admin']);
  $admin->adminProfile()->create(['admin_name'=>'Test Admin','email'=>$admin->email,'phone_number'=>'0123456789']);
  $this->actingAs($user)->post(route('patient.appointments.store'),['appointment_time'=>'09:00','symptom_details'=>['Fever']])->assertRedirect();
  $a=$user->patient->appointments()->latest('id')->firstOrFail();
  $this->assertNull($a->payment);$this->assertSame('active',$a->qrCode->status);
  $this->get(route('patient.queue.status',$a))->assertOk()->assertSee('Show this QR');
  $this->get(route('patient.payment',$a))->assertRedirect(route('patient.queue.status',$a));
  $staff=User::factory()->create(['role'=>'staff','password'=>'Test-login@123']);
  $this->actingAs($staff)->post(route('staff.station.camera.start'))->assertOk();
  $this->get(route('staff.station.status'))->assertJsonPath('today_bookings.0.scan_status','Awaiting QR');
  $this->postJson('/api/clinic/check-in',['qr_code'=>$a->qrCode->qr_code,'station_id'=>1,'auto_measure'=>true],['X-Clinic-Scanner-Key'=>'test-scanner'])->assertOk()->assertJsonPath('sensor_active',true);
  $a->refresh();$number=$a->queue->queue_number;$this->assertNotEmpty($number);
  $this->get(route('staff.station.status'))->assertJsonPath('patient.queue_number',$number)->assertJsonPath('latest_queue_number',$number)->assertJsonPath('today_bookings.0.queue',$number)->assertJsonPath('camera_active',false);
  foreach([$user,$doctorUser,$admin] as $recipient) $this->assertFalse(\Illuminate\Support\Facades\DB::table('clinic_notifications')->where('user_id',$recipient->id)->where('message','like','%'.$number.'%')->exists());
  $this->actingAs($user)->get(route('patient.queue.status',$a))->assertOk()->assertSee($number);
  $this->get(route('patient.queue.live',$a))->assertOk()->assertJsonPath('queue_number',$number);
  $this->get(route('patient.queue.status',$a))->assertDontSee('Show this QR at Blossom Clinic');
  $this->actingAs($doctorUser)->get(route('doctor.dashboard'))->assertOk()->assertSee($number);
  $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee($number);
  $this->actingAs($staff)->get(route('staff.dashboard'))->assertOk();
  $queueNoticeCount=\Illuminate\Support\Facades\DB::table('clinic_notifications')->where('user_id',$user->id)->where('message','like','%'.$number.'%')->count();
  $this->postJson('/api/clinic/check-in',['qr_code'=>$a->qrCode->qr_code],['X-Clinic-Scanner-Key'=>'test-scanner'])->assertStatus(409);
  $this->assertSame($queueNoticeCount,\Illuminate\Support\Facades\DB::table('clinic_notifications')->where('user_id',$user->id)->where('message','like','%'.$number.'%')->count());
  $this->actingAs($staff)->get(route('staff.dashboard'))->assertOk();
  $this->postJson('/api/clinic/station/heartbeat',[
   'camera'=>true,'sensor'=>true,'height_calibrated'=>true,
   'weight_connected'=>true,'weight_calibrated'=>true,
   'height_prototype_mode'=>false,'live_height_cm'=>170,'live_weight_kg'=>65,
  ],['X-Clinic-Scanner-Key'=>'test-scanner'])->assertOk();
  $this->postJson('/api/clinic/check-in',['qr_code'=>$a->qrCode->qr_code,'station_id'=>1,'auto_measure'=>true],['X-Clinic-Scanner-Key'=>'test-scanner'])->assertStatus(409)->assertJsonPath('already_used',true)->assertJsonPath('message','This QR code has already been scanned and is no longer valid. Please book the next available slot.');
  $this->postJson('/api/clinic/vitals',['qr_code'=>$a->qrCode->qr_code,'station_id'=>1,'height_cm'=>170,'weight_kg'=>65],['X-Clinic-Scanner-Key'=>'test-scanner'])->assertOk()->assertJsonPath('bmi',22.49);
  $this->assertEquals(22.49,$a->fresh()->bmi);
  $this->get(route('admin.dashboard'))->assertRedirect(route('staff.dashboard'));
  $this->actingAs($user)->get(route('clinic.vitals.latest'))->assertOk()->assertJsonPath('appointment.id',$a->id);
  $this->actingAs($doctorUser)->post(route('doctor.queue.call-next'))->assertRedirect();
  $a->refresh();$this->assertSame($doctor->id,$a->doctor_id);
  $this->post(route('doctor.appointments.complete',$a),['diagnosis'=>'Fever','treatment'=>'Rest','medicine'=>'Prescription'])->assertRedirect();
  $a->refresh();$this->assertSame('payment_required',$a->appointment_status);$this->assertSame('pending',$a->payment->payment_status);
  $this->assertSame('active',\App\Support\QueueProgress::build($a)['paymentState']);
  $this->actingAs($user)->get(route('patient.payment',$a))->assertOk();
  $this->get(route('patient.payment.return',$a->payment).'?paid=true')->assertRedirect();
  $this->assertSame('pending',$a->payment->fresh()->payment_status);
  $this->post(route('patient.payment.checkout.cancel',$a->payment))->assertRedirect();
  $this->assertSame('payment_required',$a->fresh()->appointment_status);$this->assertSame($number,$a->queue->fresh()->queue_number);
  $this->post(route('patient.payment.checkout.confirm',$a->payment),['bank'=>'Maybank2u'])->assertOk()->assertDontSee('bank_password');
  $gmailMock = \Mockery::mock(\App\Services\GoogleClinicMail::class)->makePartial();
  $gmailMock->shouldReceive('send')->once();
  $this->app->instance(\App\Services\GoogleClinicMail::class, $gmailMock);
  $this->post(route('patient.payment.checkout.sendOtp',$a->payment),['bank'=>'Maybank2u'])->assertRedirect();
  $this->post(route('patient.payment.checkout.complete',$a->payment),['bank'=>'Maybank2u','otp'=>session('payment_otp_'.$a->payment->id)])->assertRedirect();
  $this->assertSame('paid',$a->payment->fresh()->payment_status);
  $this->assertSame('completed',$a->fresh()->appointment_status);
  $this->assertSame('done',\App\Support\QueueProgress::build($a->fresh())['endState']);
  $this->get(route('account.settings'))->assertOk();
  $this->get(route('patient.appointments.index',['search'=>'fEvEr']))->assertOk()->assertSee('Fever');
  $this->get(route('clinic.search',['search'=>'FEVER']))->assertOk()->assertSee('Case Search Patient');
  $this->get(route('patient.records.index',['search'=>'fEvEr']))->assertOk()->assertSee('Fever');
  $this->actingAs($doctorUser)->get(route('doctor.dashboard'))->assertOk();
  $this->get(route('doctor.appointments.index',['search'=>'case SEARCH']))->assertOk()->assertSee('Case Search Patient');
  $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
  foreach(['patients','doctors','appointments','queue','payments'] as $section) $this->get(route('admin.'.$section.'.index',['search'=>'TeSt']))->assertOk();
  $this->get(route('admin.payments.index',['status'=>'paid']))->assertOk()->assertSee('Case Search Patient');
  $this->get(route('account.settings'))->assertOk();
  $this->actingAs($user)->put(route('patient.profile.update'),['patient_name'=>'Case Search Patient','ic_number'=>$user->patient->ic_number,'phone_number'=>'0123456789','email'=>$user->email,'gender'=>'Other','avatar_choice'=>3])->assertRedirect();
  $this->assertSame('images/avatars/bloom-3.svg',$user->patient->fresh()->avatar);
  $this->travelBack();
 }

 public function test_missed_check_in_cancels_qr_and_keeps_another_patients_slot_reserved(): void {
  $this->travelTo(\Carbon\Carbon::parse('2031-02-05 16:40:00'));
  config(['services.clinic_scanner.token'=>'test-scanner']);
  $patient=User::factory()->create(['role'=>'patient','password'=>'Test-login@123']);
  $patient->patient()->create(['patient_name'=>'Late Arrival','ic_number'=>'TEST'.random_int(100000,999999),'phone_number'=>'0123456789','email'=>$patient->email,'gender'=>'Other']);
  $other=User::factory()->create(['role'=>'patient','password'=>'Test-login@123']);
  $other->patient()->create(['patient_name'=>'On Time','ic_number'=>'TEST'.random_int(100000,999999),'phone_number'=>'0123456789','email'=>$other->email,'gender'=>'Other']);

  $this->actingAs($patient)->post(route('patient.appointments.store'),['appointment_time'=>'17:00','symptom_details'=>['Fever']])->assertRedirect();
  $missed=$patient->patient->appointments()->latest('id')->firstOrFail();
  $this->actingAs($other)->post(route('patient.appointments.store'),['appointment_time'=>'17:30','symptom_details'=>['Cough']])->assertRedirect();
  $reserved=$other->patient->appointments()->latest('id')->firstOrFail();

  $this->travelTo(\Carbon\Carbon::parse('2031-02-05 17:00:00'));
  $this->actingAs($patient)->get(route('patient.dashboard'))->assertOk()->assertSee('Cancelled · missed check-in');
  $this->assertSame('cancelled',$missed->fresh()->appointment_status);
  $this->assertNotNull($missed->fresh()->missed_check_in_at);
  $this->assertNull($missed->fresh()->active_slot_key);
  $this->assertSame('revoked',$missed->qrCode()->firstOrFail()->status);
  $this->postJson('/api/clinic/check-in',['qr_code'=>$missed->qrCode->qr_code,'station_id'=>1],['X-Clinic-Scanner-Key'=>'test-scanner'])->assertStatus(409);
  $this->actingAs($patient)->post(route('patient.appointments.store'),['appointment_time'=>'17:30','symptom_details'=>['Fever']])->assertSessionHasErrors('appointment_time');
  $this->assertSame('awaiting_qr_scan',$reserved->fresh()->appointment_status);
  $this->post(route('patient.appointments.store'),['appointment_time'=>'18:00','symptom_details'=>['Fever']])->assertRedirect();
  $this->assertSame('active',$patient->patient->appointments()->latest('id')->firstOrFail()->qrCode->status);
  $this->travelBack();
 }
 public function test_timely_offline_scan_is_reconciled_after_the_slot_once(): void {
  $this->travelTo(\Carbon\Carbon::parse('2031-02-05 16:40:00'));
  config(['services.clinic_scanner.token'=>'test-scanner']);
  $user = User::factory()->create(['role'=>'patient','password'=>'Test-login@123']);
  $user->patient()->create(['patient_name'=>'Offline Test','ic_number'=>'TEST123456','phone_number'=>'0123456789','email'=>$user->email,'gender'=>'Other']);
  $this->actingAs($user)->post(route('patient.appointments.store'),['appointment_time'=>'17:00','symptom_details'=>['Fever']])->assertRedirect();
  $appointment = $user->patient->appointments()->firstOrFail();
  $headers = ['X-Clinic-Scanner-Key'=>'test-scanner'];
  $scan = ['qr_code'=>$appointment->qrCode->qr_code,'station_id'=>1,'auto_measure'=>true];
  $this->travelTo(\Carbon\Carbon::parse('2031-02-05 17:05:00'));
  app(\App\Services\ClinicNoShowService::class)->expireDue();
  $this->postJson('/api/clinic/check-in',$scan+['captured_at'=>'2031-02-05T17:01:00+08:00'],$headers)->assertStatus(409);
  $scan['captured_at'] = '2031-02-05T16:59:00+08:00';
  $number = $this->postJson('/api/clinic/check-in',$scan,$headers)->assertOk()->assertJsonPath('sensor_active',true)->json('queue_number');
  $this->postJson('/api/clinic/check-in',$scan,$headers)->assertStatus(409)->assertJsonPath('already_used',true)->assertJsonPath('message','This QR code has already been scanned and is no longer valid. Please book the next available slot.');
  $this->assertSame($number,$appointment->queue()->firstOrFail()->queue_number);
  $this->assertNull($appointment->fresh()->missed_check_in_at);
  $this->travelBack();
 }
 public function test_notifications_are_unavailable_and_identity_documents_stay_private(): void {
  $a=User::factory()->create(['password'=>'Test-login@123','role'=>'patient']);$b=User::factory()->create(['password'=>'Test-login@123','role'=>'patient']);
  \Illuminate\Support\Facades\DB::table('clinic_notifications')->insert(['user_id'=>$b->id,'message'=>'PRIVATE OTHER VISIT','url'=>'/','created_at'=>now(),'updated_at'=>now()]);
  $this->actingAs($a)->get('/notifications')->assertNotFound();
  $this->get(route('account.identity.document',1))->assertForbidden();
 }
 public function test_secondary_verification_gates_account_pages(): void {
  $user=User::factory()->create(['password'=>'Test-login@123','role'=>'patient']);
  $user->forceFill(['email_second_factor'=>true])->save();
  $this->actingAs($user)->get(route('account.settings'))->assertRedirect(route('account.challenge'));
  $this->get(route('account.challenge'))->assertOk();
 }
}
