import 'package:altahdir_app/features/attendance/data/models/attendance_model.dart';
import 'package:equatable/equatable.dart';

abstract class HistoryState extends Equatable {
  const HistoryState();

  @override
  List<Object?> get props => [];
}

class HistoryInitial extends HistoryState {}

class HistoryLoading extends HistoryState {}

class HistoryLoaded extends HistoryState {
  final List<AttendanceModel> attendances;
  final int selectedMonth;
  final int selectedYear;
  final String? selectedStatus;

  const HistoryLoaded({
    required this.attendances,
    required this.selectedMonth,
    required this.selectedYear,
    this.selectedStatus,
  });

  @override
  List<Object?> get props => [attendances, selectedMonth, selectedYear, selectedStatus];
}

class HistoryFailure extends HistoryState {
  final String message;

  const HistoryFailure({required this.message});

  @override
  List<Object?> get props => [message];
}
