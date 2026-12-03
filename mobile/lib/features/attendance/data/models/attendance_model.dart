import 'package:altahdir_app/features/attendance/data/models/shift_model.dart';
import 'package:equatable/equatable.dart';

class AttendanceModel extends Equatable {
  final int id;
  final int employeeId;
  final int? shiftId;
  final String date;
  final String? checkInAt;
  final String? checkOutAt;
  final String statusCode;
  final String statusLabel;
  final String? verificationMethodCode;
  final String? verificationMethodLabel;
  final int lateMinutes;
  final int earlyLeaveMinutes;
  final double totalWorkingHours;
  final String? checkInDeviceId;
  final String? checkOutDeviceId;
  final String? notes;
  final bool adminOverride;
  final ShiftModel? shift;

  const AttendanceModel({
    required this.id,
    required this.employeeId,
    this.shiftId,
    required this.date,
    this.checkInAt,
    this.checkOutAt,
    required this.statusCode,
    required this.statusLabel,
    this.verificationMethodCode,
    this.verificationMethodLabel,
    required this.lateMinutes,
    required this.earlyLeaveMinutes,
    required this.totalWorkingHours,
    this.checkInDeviceId,
    this.checkOutDeviceId,
    this.notes,
    required this.adminOverride,
    this.shift,
  });

  factory AttendanceModel.fromJson(Map<String, dynamic> json) {
    return AttendanceModel(
      id: json['id'] ?? 0,
      employeeId: json['employee_id'] ?? 0,
      shiftId: json['shift_id'],
      date: json['date'] ?? '',
      checkInAt: json['check_in_at'],
      checkOutAt: json['check_out_at'],
      statusCode: json['status']?['code'] ?? 'absent',
      statusLabel: json['status']?['label'] ?? 'غائب',
      verificationMethodCode: json['verification_method']?['code'],
      verificationMethodLabel: json['verification_method']?['label'],
      lateMinutes: json['late_minutes'] ?? 0,
      earlyLeaveMinutes: json['early_leave_minutes'] ?? 0,
      totalWorkingHours: (json['total_working_hours'] as num?)?.toDouble() ?? 0.0,
      checkInDeviceId: json['check_in_device_id'],
      checkOutDeviceId: json['check_out_device_id'],
      notes: json['notes'],
      adminOverride: json['admin_override'] ?? false,
      shift: json['shift'] != null ? ShiftModel.fromJson(json['shift']) : null,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'employee_id': employeeId,
      'shift_id': shiftId,
      'date': date,
      'check_in_at': checkInAt,
      'check_out_at': checkOutAt,
      'status': {
        'code': statusCode,
        'label': statusLabel,
      },
      'verification_method': verificationMethodCode != null
          ? {
              'code': verificationMethodCode,
              'label': verificationMethodLabel,
            }
          : null,
      'late_minutes': lateMinutes,
      'early_leave_minutes': earlyLeaveMinutes,
      'total_working_hours': totalWorkingHours,
      'check_in_device_id': checkInDeviceId,
      'check_out_device_id': checkOutDeviceId,
      'notes': notes,
      'admin_override': adminOverride,
      'shift': shift?.toJson(),
    };
  }

  @override
  List<Object?> get props => [
        id,
        employeeId,
        shiftId,
        date,
        checkInAt,
        checkOutAt,
        statusCode,
        statusLabel,
        verificationMethodCode,
        verificationMethodLabel,
        lateMinutes,
        earlyLeaveMinutes,
        totalWorkingHours,
        checkInDeviceId,
        checkOutDeviceId,
        notes,
        adminOverride,
        shift,
      ];
}
