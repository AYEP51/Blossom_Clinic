<?php
namespace App\Http\Controllers;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Doctor;
use App\Support\ClinicSearch;
use Illuminate\Http\Request;
class ClinicSearchController extends Controller {
 public function index(Request $r) {
  $r->validate(['search'=>['nullable','string','max:200']]);$search=trim((string)$r->query('search'));$results=[];$role=$r->user()->role;
  if($search!=='') {
   $query=Appointment::with('patient','doctor','payment','queue');
   if($role==='patient')$query->where('patient_id',$r->user()->patient?->id ?? 0);
   elseif($role==='doctor')$query->where(fn($q)=>$q->whereNull('doctor_id')->orWhere('doctor_id',$r->user()->doctor?->id ?? 0));
   elseif($role!=='admin')abort(403);
   ClinicSearch::apply($query,$search);
   foreach($query->orderBy('id')->limit(50)->get() as $a)$results[]=['title'=>'Visit #'.$a->id.' · '.$a->patient->patient_name,'detail'=>$a->appointment_date->format('d M Y').' · '.str_replace('_',' ',$a->appointment_status),'url'=>$role==='admin'?route('admin.appointments.show',$a):($role==='patient'?route('patient.queue.status',$a):route('doctor.appointments.index',['search'=>'#'.$a->patient_id]))];
   if($role==='admin')foreach([Patient::class,Doctor::class] as $model) {
    $q=$model::query();ClinicSearch::apply($q,$search);
    foreach($q->orderBy('id')->limit(30)->get() as $item){$isPatient=$item instanceof Patient;$results[]=['title'=>($isPatient?'Patient':'Doctor').' #'.$item->id.' · '.($isPatient?$item->patient_name:$item->doctor_name),'detail'=>$item->email,'url'=>route($isPatient?'admin.patients.show':'admin.doctors.show',$item)];}
   }
  }
  return view('search',compact('search','results'));
 }
}
