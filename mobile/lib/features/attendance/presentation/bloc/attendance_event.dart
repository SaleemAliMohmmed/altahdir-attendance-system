import 'package:equatable/equatable.dart';

abstract class AttendanceEvent extends Equatable {
  const AttendanceEvent();

  @override
  List<Object?> get props => [];
}

class LoadTodayStatusEvent extends AttendanceEvent {
  final bool isSilent;

  const LoadTodayStatusEvent({this.isSilent = false});

  @override
  List<Object?> get props => [isSilent];
}

class CheckInRequestedEvent extends AttendanceEvent {
  final String verificationMethod;
  final String? pinCode;
  final double? latitude;
  final double? longitude;
  final String? notes;

  const CheckInRequestedEvent({
    this.verificationMethod = 'button',
    this.pinCode,
    this.latitude,
    this.longitude,
    this.notes,
  });

  @override
  List<Object?> get props => [verificationMethod, pinCode, latitude, longitude, notes];
}

class CheckOutRequestedEvent extends AttendanceEvent {
  final String verificationMethod;
  final double? latitude;
  final double? longitude;
  final String? notes;

  const CheckOutRequestedEvent({
    this.verificationMethod = 'button',
    this.latitude,
    this.longitude,
    this.notes,
  });

  @override
  List<Object?> get props => [verificationMethod, latitude, longitude, notes];
}
