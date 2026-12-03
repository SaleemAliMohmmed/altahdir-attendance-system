import 'package:equatable/equatable.dart';

abstract class HistoryEvent extends Equatable {
  const HistoryEvent();

  @override
  List<Object?> get props => [];
}

class LoadHistoryEvent extends HistoryEvent {
  final int? month;
  final int? year;
  final String? status;

  const LoadHistoryEvent({
    this.month,
    this.year,
    this.status,
  });

  @override
  List<Object?> get props => [month, year, status];
}
