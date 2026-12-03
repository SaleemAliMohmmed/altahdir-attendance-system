import 'package:equatable/equatable.dart';

class PeriodModel extends Equatable {
  final int id;
  final String name;
  final int periodOrder;
  final String startTime;
  final String endTime;
  final String checkInStartTime;
  final String checkInEndTime;
  final String checkOutStartTime;
  final String checkOutEndTime;
  final int gracePeriodMinutes;
  final double workingHours;
  final bool isAttendanceOpen;
  final bool isCheckInOpen;
  final bool isCheckOutOpen;
  final String status; // 'upcoming', 'open_for_check_in', 'in_progress', 'completed'
  final bool isCheckedIn;
  final bool isCheckedOut;
  final String? checkInTime;
  final String? checkOutTime;
  final int lateMinutes;
  final String? statusCode;
  final String? statusLabel;

  const PeriodModel({
    required this.id,
    required this.name,
    required this.periodOrder,
    required this.startTime,
    required this.endTime,
    required this.checkInStartTime,
    required this.checkInEndTime,
    required this.checkOutStartTime,
    required this.checkOutEndTime,
    required this.gracePeriodMinutes,
    required this.workingHours,
    required this.isAttendanceOpen,
    required this.isCheckInOpen,
    required this.isCheckOutOpen,
    required this.status,
    required this.isCheckedIn,
    required this.isCheckedOut,
    this.checkInTime,
    this.checkOutTime,
    this.lateMinutes = 0,
    this.statusCode,
    this.statusLabel,
  });

  factory PeriodModel.fromJson(Map<String, dynamic> json) {
    return PeriodModel(
      id: json['id'] ?? 0,
      name: json['name'] ?? '',
      periodOrder: json['period_order'] ?? 1,
      startTime: json['start_time'] ?? '',
      endTime: json['end_time'] ?? '',
      checkInStartTime: json['check_in_start_time'] ?? '',
      checkInEndTime: json['check_in_end_time'] ?? '',
      checkOutStartTime: json['check_out_start_time'] ?? '',
      checkOutEndTime: json['check_out_end_time'] ?? '',
      gracePeriodMinutes: json['grace_period_minutes'] ?? 15,
      workingHours: (json['working_hours'] as num?)?.toDouble() ?? 0.0,
      isAttendanceOpen: json['is_attendance_open'] ?? true,
      isCheckInOpen: json['is_check_in_open'] ?? false,
      isCheckOutOpen: json['is_check_out_open'] ?? false,
      status: json['status'] ?? 'upcoming',
      isCheckedIn: json['is_checked_in'] ?? false,
      isCheckedOut: json['is_checked_out'] ?? false,
      checkInTime: json['check_in_time'],
      checkOutTime: json['check_out_time'],
      lateMinutes: json['late_minutes'] ?? 0,
      statusCode: json['status_code'],
      statusLabel: json['status_label'],
    );
  }

  @override
  List<Object?> get props => [
        id,
        name,
        periodOrder,
        startTime,
        endTime,
        checkInStartTime,
        checkInEndTime,
        checkOutStartTime,
        checkOutEndTime,
        gracePeriodMinutes,
        workingHours,
        isAttendanceOpen,
        isCheckInOpen,
        isCheckOutOpen,
        status,
        isCheckedIn,
        isCheckedOut,
        checkInTime,
        checkOutTime,
        lateMinutes,
        statusCode,
        statusLabel,
      ];
}
