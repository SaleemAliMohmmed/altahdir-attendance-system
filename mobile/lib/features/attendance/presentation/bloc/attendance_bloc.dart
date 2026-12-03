import 'package:altahdir_app/core/network/api_exceptions.dart';
import 'package:altahdir_app/features/attendance/data/models/today_status_model.dart';
import 'package:altahdir_app/features/attendance/data/repositories/attendance_repository.dart';
import 'package:altahdir_app/features/attendance/presentation/bloc/attendance_event.dart';
import 'package:altahdir_app/features/attendance/presentation/bloc/attendance_state.dart';
import 'package:flutter_bloc/flutter_bloc.dart';

class AttendanceBloc extends Bloc<AttendanceEvent, AttendanceState> {
  final AttendanceRepository _attendanceRepository;
  TodayStatusModel? _lastKnownStatus;

  AttendanceBloc({required AttendanceRepository attendanceRepository})
      : _attendanceRepository = attendanceRepository,
        super(AttendanceInitial()) {
    on<LoadTodayStatusEvent>(_onLoadTodayStatus);
    on<CheckInRequestedEvent>(_onCheckInRequested);
    on<CheckOutRequestedEvent>(_onCheckOutRequested);
  }

  Future<void> _onLoadTodayStatus(
    LoadTodayStatusEvent event,
    Emitter<AttendanceState> emit,
  ) async {
    if (!event.isSilent) {
      emit(AttendanceLoading());
    }
    try {
      final status = await _attendanceRepository.getTodayStatus();
      _lastKnownStatus = status;
      emit(AttendanceLoaded(todayStatus: status));
    } on ApiException catch (e) {
      emit(AttendanceFailure(message: e.message, currentStatus: _lastKnownStatus));
    } catch (e) {
      emit(AttendanceFailure(message: e.toString(), currentStatus: _lastKnownStatus));
    }
  }

  Future<void> _onCheckInRequested(
    CheckInRequestedEvent event,
    Emitter<AttendanceState> emit,
  ) async {
    emit(AttendanceActionInProgress(
      currentStatus: _lastKnownStatus,
      actionLabel: 'جاري تسجيل الحضور...',
    ));

    try {
      final attendance = await _attendanceRepository.checkIn(
        verificationMethod: event.verificationMethod,
        pinCode: event.pinCode,
        latitude: event.latitude,
        longitude: event.longitude,
        notes: event.notes,
      );

      emit(AttendanceActionSuccess(
        attendance: attendance,
        message: 'تم تسجيل حضورك بنجاح. يوم عمل موفق!',
        isCheckIn: true,
      ));

      // Refresh today status after check-in
      final updatedStatus = await _attendanceRepository.getTodayStatus();
      _lastKnownStatus = updatedStatus;
      emit(AttendanceLoaded(
        todayStatus: updatedStatus,
        successMessage: 'تم تسجيل حضورك بنجاح. يوم عمل موفق!',
      ));
    } on ApiException catch (e) {
      emit(AttendanceFailure(message: e.message, currentStatus: _lastKnownStatus));
    } catch (e) {
      emit(AttendanceFailure(message: e.toString(), currentStatus: _lastKnownStatus));
    }
  }

  Future<void> _onCheckOutRequested(
    CheckOutRequestedEvent event,
    Emitter<AttendanceState> emit,
  ) async {
    emit(AttendanceActionInProgress(
      currentStatus: _lastKnownStatus,
      actionLabel: 'جاري تسجيل الانصراف...',
    ));

    try {
      final attendance = await _attendanceRepository.checkOut(
        verificationMethod: event.verificationMethod,
        latitude: event.latitude,
        longitude: event.longitude,
        notes: event.notes,
      );

      emit(AttendanceActionSuccess(
        attendance: attendance,
        message: 'تم تسجيل انصرافك بنجاح. شكراً لجهودك اليوم!',
        isCheckIn: false,
      ));

      // Refresh today status after check-out
      final updatedStatus = await _attendanceRepository.getTodayStatus();
      _lastKnownStatus = updatedStatus;
      emit(AttendanceLoaded(
        todayStatus: updatedStatus,
        successMessage: 'تم تسجيل انصرافك بنجاح. شكراً لجهودك اليوم!',
      ));
    } on ApiException catch (e) {
      emit(AttendanceFailure(message: e.message, currentStatus: _lastKnownStatus));
    } catch (e) {
      emit(AttendanceFailure(message: e.toString(), currentStatus: _lastKnownStatus));
    }
  }
}
