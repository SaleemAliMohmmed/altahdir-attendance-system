import 'package:altahdir_app/features/attendance/data/models/attendance_model.dart';
import 'package:altahdir_app/features/attendance/data/models/today_status_model.dart';
import 'package:equatable/equatable.dart';

abstract class AttendanceState extends Equatable {
  const AttendanceState();

  @override
  List<Object?> get props => [];
}

class AttendanceInitial extends AttendanceState {}

class AttendanceLoading extends AttendanceState {}

class AttendanceLoaded extends AttendanceState {
  final TodayStatusModel todayStatus;
  final String? successMessage;

  const AttendanceLoaded({
    required this.todayStatus,
    this.successMessage,
  });

  @override
  List<Object?> get props => [todayStatus, successMessage];
}

class AttendanceActionInProgress extends AttendanceState {
  final TodayStatusModel? currentStatus;
  final String actionLabel;

  const AttendanceActionInProgress({
    this.currentStatus,
    required this.actionLabel,
  });

  @override
  List<Object?> get props => [currentStatus, actionLabel];
}

class AttendanceActionSuccess extends AttendanceState {
  final AttendanceModel attendance;
  final String message;
  final bool isCheckIn;

  const AttendanceActionSuccess({
    required this.attendance,
    required this.message,
    required this.isCheckIn,
  });

  @override
  List<Object?> get props => [attendance, message, isCheckIn];
}

class AttendanceFailure extends AttendanceState {
  final String message;
  final TodayStatusModel? currentStatus;

  const AttendanceFailure({
    required this.message,
    this.currentStatus,
  });

  @override
  List<Object?> get props => [message, currentStatus];
}
