import 'package:equatable/equatable.dart';

class ShiftModel extends Equatable {
  final int id;
  final String name;
  final String code;
  final String startTime;
  final String endTime;
  final String checkInStartTime;
  final String checkInEndTime;
  final String checkOutStartTime;
  final String checkOutEndTime;
  final int gracePeriodMinutes;
  final double workingHours;
  final bool isAttendanceOpen;
  final bool isActive;
  final bool isCheckInWindowOpen;
  final bool isCheckOutWindowOpen;

  const ShiftModel({
    required this.id,
    required this.name,
    required this.code,
    required this.startTime,
    required this.endTime,
    required this.checkInStartTime,
    required this.checkInEndTime,
    required this.checkOutStartTime,
    required this.checkOutEndTime,
    required this.gracePeriodMinutes,
    required this.workingHours,
    required this.isAttendanceOpen,
    required this.isActive,
    required this.isCheckInWindowOpen,
    required this.isCheckOutWindowOpen,
  });

  factory ShiftModel.fromJson(Map<String, dynamic> json) {
    return ShiftModel(
      id: json['id'] ?? 0,
      name: json['name'] ?? '',
      code: json['code'] ?? '',
      startTime: json['start_time'] ?? '',
      endTime: json['end_time'] ?? '',
      checkInStartTime: json['check_in_start_time'] ?? '',
      checkInEndTime: json['check_in_end_time'] ?? '',
      checkOutStartTime: json['check_out_start_time'] ?? '',
      checkOutEndTime: json['check_out_end_time'] ?? '',
      gracePeriodMinutes: json['grace_period_minutes'] ?? 15,
      workingHours: (json['working_hours'] as num?)?.toDouble() ?? 8.0,
      isAttendanceOpen: json['is_attendance_open'] ?? true,
      isActive: json['is_active'] ?? true,
      isCheckInWindowOpen: json['is_check_in_window_open'] ?? true,
      isCheckOutWindowOpen: json['is_check_out_window_open'] ?? false,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'name': name,
      'code': code,
      'start_time': startTime,
      'end_time': endTime,
      'check_in_start_time': checkInStartTime,
      'check_in_end_time': checkInEndTime,
      'check_out_start_time': checkOutStartTime,
      'check_out_end_time': checkOutEndTime,
      'grace_period_minutes': gracePeriodMinutes,
      'working_hours': workingHours,
      'is_attendance_open': isAttendanceOpen,
      'is_active': isActive,
      'is_check_in_window_open': isCheckInWindowOpen,
      'is_check_out_window_open': isCheckOutWindowOpen,
    };
  }

  @override
  List<Object?> get props => [
        id,
        name,
        code,
        startTime,
        endTime,
        checkInStartTime,
        checkInEndTime,
        checkOutStartTime,
        checkOutEndTime,
        gracePeriodMinutes,
        workingHours,
        isAttendanceOpen,
        isActive,
        isCheckInWindowOpen,
        isCheckOutWindowOpen,
      ];
}
