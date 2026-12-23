<?php
namespace App\Support;
class ClinicSearch {
 public static function apply($query, ?string $search): void {
  if (!filled($search)) return;
  // A # reference is a patient ID on visit lists, not a match against dates or amounts.
  if (preg_match('/^#(\d+)$/', trim($search), $matches)) {
   $table = $query->getModel()->getTable();
   $id = (int) $matches[1];
   if (in_array($table, ['appointments', 'medical_records'], true)) $query->where('patient_id', $id);
   elseif (in_array($table, ['clinic_queues', 'payments'], true)) $query->whereHas('appointment', fn ($q) => $q->where('patient_id', $id));
   else $query->whereKey($id);
   return;
  }
  $castType = $query->getConnection()->getDriverName() === 'pgsql' ? 'TEXT' : 'CHAR';
  $maps = [
   'appointments'=>['id','service_type','slot_window','appointment_date','appointment_time','appointment_status','symptom_details','reason','patient.patient_name','patient.ic_number','patient.email','patient.phone_number','doctor.doctor_name','doctor.room','payment.payment_status','payment.payment_amount','queue.queue_number','queue.queue_status','qrCode.qr_code'],
   'patients'=>['id','patient_name','ic_number','email','phone_number','gender','address','appointments.appointment_status'],
   'doctors'=>['id','doctor_name','email','phone_number','specialization','room'],
   'users'=>['id','name','email'],
   'clinic_expenses'=>['id','title','category','amount','notes','expense_date','recordedBy.name'],
   'payments'=>['id','payment_method','payment_status','payment_amount','payment_date','gateway_reference','appointment.id','appointment.service_type','appointment.appointment_date','appointment.patient.patient_name','appointment.patient.ic_number','appointment.doctor.doctor_name','appointment.queue.queue_number'],
   'clinic_queues'=>['id','queue_number','queue_status','room','appointment.id','appointment.service_type','appointment.patient.patient_name','appointment.patient.ic_number','appointment.doctor.doctor_name'],
   'medical_records'=>['id','diagnosis','treatment','medicine','notes','prescription_record','record_date','patient.patient_name','doctor.doctor_name','doctor.specialization','appointment.queue.queue_number','appointment.payment.payment_status'],
  ];
  $fields=$maps[$query->getModel()->getTable()] ?? [];
  foreach (preg_split('/\s+/u',mb_strtolower(trim($search))) as $word) {
   $word=ltrim($word,'#'); $like='%'.str_replace(['!','%','_'],['!!','!%','!_'],$word).'%';
   $query->where(function($q) use($fields,$like,$castType) {
    foreach($fields as $field) {
     $parts=explode('.',$field); $column=array_pop($parts);
     $match=fn($sub)=>$sub->whereRaw("LOWER(REPLACE(CAST(".$sub->getModel()->getTable().".".$column." AS ".$castType."), '_', ' ')) LIKE ? ESCAPE '!'",[$like]);
     if($parts) $q->orWhereHas(implode('.',$parts),$match); else $q->orWhere($match);
    }
   });
  }
 }
}
