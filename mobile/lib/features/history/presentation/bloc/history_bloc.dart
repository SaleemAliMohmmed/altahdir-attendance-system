import 'package:altahdir_app/core/network/api_exceptions.dart';
import 'package:altahdir_app/features/attendance/data/repositories/attendance_repository.dart';
import 'package:altahdir_app/features/history/presentation/bloc/history_event.dart';
import 'package:altahdir_app/features/history/presentation/bloc/history_state.dart';
import 'package:flutter_bloc/flutter_bloc.dart';

class HistoryBloc extends Bloc<HistoryEvent, HistoryState> {
  final AttendanceRepository _attendanceRepository;

  HistoryBloc({required AttendanceRepository attendanceRepository})
      : _attendanceRepository = attendanceRepository,
        super(HistoryInitial()) {
    on<LoadHistoryEvent>(_onLoadHistory);
  }

  Future<void> _onLoadHistory(
    LoadHistoryEvent event,
    Emitter<HistoryState> emit,
  ) async {
    emit(HistoryLoading());
    final now = DateTime.now();
    final month = event.month ?? now.month;
    final year = event.year ?? now.year;

    try {
      final records = await _attendanceRepository.getHistory(
        month: month,
        year: year,
        status: event.status,
      );

      emit(HistoryLoaded(
        attendances: records,
        selectedMonth: month,
        selectedYear: year,
        selectedStatus: event.status,
      ));
    } on ApiException catch (e) {
      emit(HistoryFailure(message: e.message));
    } catch (e) {
      emit(HistoryFailure(message: e.toString()));
    }
  }
}
