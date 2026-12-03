import 'package:altahdir_app/features/attendance/data/models/attendance_model.dart';
import 'package:altahdir_app/features/attendance/data/models/period_model.dart';
import 'package:altahdir_app/features/attendance/data/models/shift_model.dart';
import 'package:equatable/equatable.dart';

class TodayStatusModel extends Equatable {
  final String date;
  final String currentTime;
  final bool hasCheckedIn;
  final bool hasCheckedOut;
  final bool isCurrentlyWorking;
  final bool isCompleted;
  final String? checkInTime;
  final String? checkOutTime;
  final String? statusCode;
  final String? statusLabel;
  final int lateMinutes;
  final double currentWorkingHours;
  final ShiftModel? shift;
  final List<PeriodModel> periods;
  final PeriodModel? activePeriod;
  final AttendanceModel? attendance;
  final bool isFriday;
  final bool canCheckIn;
  final bool canCheckOut;

  const TodayStatusModel({
    required this.date,
    required this.currentTime,
    required this.hasCheckedIn,
    required this.hasCheckedOut,
    this.isCurrentlyWorking = false,
    this.isCompleted = false,
    this.checkInTime,
    this.checkOutTime,
    this.statusCode,
    this.statusLabel,
    required this.lateMinutes,
    required this.currentWorkingHours,
    this.shift,
    this.periods = const [],
    this.activePeriod,
    this.attendance,
    this.isFriday = false,
    this.canCheckIn = false,
    this.canCheckOut = false,
  });

  bool get isTodayFriday {
    if (isFriday) return true;
    if (date.isNotEmpty) {
      try {
        final parsedDate = DateTime.parse(date);
        return parsedDate.weekday == DateTime.friday;
      } catch (_) {}
    }
    return DateTime.now().weekday == DateTime.friday;
  }

  factory TodayStatusModel.fromJson(Map<String, dynamic> json) {
    bool isFridayJson = json['is_friday'] ?? json['is_weekend'] ?? false;
    if (!isFridayJson && json['date'] != null) {
      try {
        final parsed = DateTime.parse(json['date']);
        if (parsed.weekday == DateTime.friday) {
          isFridayJson = true;
        }
      } catch (_) {}
    }

    // Parse periods list if present
    List<PeriodModel> parsedPeriods = [];
    if (json['periods'] is List) {
      parsedPeriods = (json['periods'] as List)
          .map((p) => PeriodModel.fromJson(p as Map<String, dynamic>))
          .toList();
    }

    PeriodModel? parsedActivePeriod;
    if (json['active_period'] != null && json['active_period'] is Map<String, dynamic>) {
      parsedActivePeriod = PeriodModel.fromJson(json['active_period']);
    } else if (parsedPeriods.isNotEmpty) {
      parsedActivePeriod = parsedPeriods.firstWhere(
        (p) => p.status == 'in_progress' || p.status == 'open_for_check_in',
        orElse: () => parsedPeriods.first,
      );
    }

    // Parse attendance (active, latest, or primary attendance)
    AttendanceModel? attendanceModel;
    if (json['attendance'] != null && json['attendance'] is Map<String, dynamic>) {
      attendanceModel = AttendanceModel.fromJson(json['attendance']);
    } else if (json['active_attendance'] != null && json['active_attendance'] is Map<String, dynamic>) {
      attendanceModel = AttendanceModel.fromJson(json['active_attendance']);
    } else if (json['latest_attendance'] != null && json['latest_attendance'] is Map<String, dynamic>) {
      attendanceModel = AttendanceModel.fromJson(json['latest_attendance']);
    }

    final hasCheckedIn = json['has_checked_in'] ?? (attendanceModel?.checkInAt != null);
    final hasCheckedOut = json['has_checked_out'] ?? (attendanceModel?.checkOutAt != null);
    final isWorking = json['is_currently_working'] ?? (hasCheckedIn && !hasCheckedOut);
    final isCompleted = json['is_completed'] ?? (hasCheckedIn && hasCheckedOut);

    String? checkInTime = json['check_in_time'];
    if (checkInTime == null && attendanceModel?.checkInAt != null) {
      checkInTime = attendanceModel!.checkInAt;
    }

    String? checkOutTime = json['check_out_time'];
    if (checkOutTime == null && attendanceModel?.checkOutAt != null) {
      checkOutTime = attendanceModel!.checkOutAt;
    }

    String? statusCode = json['status'] is Map ? json['status']['code'] : json['status_code'];
    String? statusLabel = json['status'] is Map ? json['status']['label'] : json['status_label'];
    if (statusCode == null && attendanceModel != null) {
      statusCode = attendanceModel.statusCode;
      statusLabel = attendanceModel.statusLabel;
    }

    int lateMinutes = json['late_minutes'] ?? attendanceModel?.lateMinutes ?? 0;
    double currentWorkingHours = (json['current_working_hours'] as num?)?.toDouble() ??
        (json['total_working_hours_today'] as num?)?.toDouble() ??
        attendanceModel?.totalWorkingHours ??
        0.0;

    return TodayStatusModel(
      date: json['date'] ?? '',
      currentTime: json['current_time'] ?? '',
      hasCheckedIn: hasCheckedIn,
      hasCheckedOut: hasCheckedOut,
      isCurrentlyWorking: isWorking,
      isCompleted: isCompleted,
      checkInTime: checkInTime,
      checkOutTime: checkOutTime,
      statusCode: statusCode,
      statusLabel: statusLabel,
      lateMinutes: lateMinutes,
      currentWorkingHours: currentWorkingHours,
      shift: json['shift'] != null ? ShiftModel.fromJson(json['shift']) : null,
      periods: parsedPeriods,
      activePeriod: parsedActivePeriod,
      attendance: attendanceModel,
      isFriday: isFridayJson,
      canCheckIn: json['can_check_in'] ?? (!isWorking && !isCompleted),
      canCheckOut: json['can_check_out'] ?? isWorking,
    );
  }

  @override
  List<Object?> get props => [
        date,
        currentTime,
        hasCheckedIn,
        hasCheckedOut,
        isCurrentlyWorking,
        isCompleted,
        checkInTime,
        checkOutTime,
        statusCode,
        statusLabel,
        lateMinutes,
        currentWorkingHours,
        shift,
        periods,
        activePeriod,
        attendance,
        isFriday,
        canCheckIn,
        canCheckOut,
      ];
}
