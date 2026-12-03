import 'package:altahdir_app/features/attendance/data/models/shift_model.dart';
import 'package:equatable/equatable.dart';

class EmployeeModel extends Equatable {
  final int id;
  final String employeeCode;
  final String? nationalId;
  final String? phone;
  final String jobTitle;
  final String? department;
  final String salaryTypeCode;
  final String salaryTypeLabel;
  final double baseSalary;
  final double? hourlyRate;
  final double effectiveHourlyRate;
  final double workHoursPerDay;
  final String? dateOfJoining;
  final String statusCode;
  final String statusLabel;
  final String? deviceId;
  final String? deviceModel;
  final String? deviceName;
  final bool isDeviceLocked;
  final bool hasPinConfigured;
  final ShiftModel? shift;

  const EmployeeModel({
    required this.id,
    required this.employeeCode,
    this.nationalId,
    this.phone,
    required this.jobTitle,
    this.department,
    required this.salaryTypeCode,
    required this.salaryTypeLabel,
    required this.baseSalary,
    this.hourlyRate,
    required this.effectiveHourlyRate,
    required this.workHoursPerDay,
    this.dateOfJoining,
    required this.statusCode,
    required this.statusLabel,
    this.deviceId,
    this.deviceModel,
    this.deviceName,
    required this.isDeviceLocked,
    required this.hasPinConfigured,
    this.shift,
  });

  factory EmployeeModel.fromJson(Map<String, dynamic> json) {
    return EmployeeModel(
      id: json['id'] ?? 0,
      employeeCode: json['employee_code'] ?? '',
      nationalId: json['national_id'],
      phone: json['phone'],
      jobTitle: json['job_title'] ?? '',
      department: json['department'],
      salaryTypeCode: json['salary_type']?['code'] ?? 'monthly',
      salaryTypeLabel: json['salary_type']?['label'] ?? 'راتب شهري',
      baseSalary: (json['base_salary'] as num?)?.toDouble() ?? 0.0,
      hourlyRate: (json['hourly_rate'] as num?)?.toDouble(),
      effectiveHourlyRate: (json['effective_hourly_rate'] as num?)?.toDouble() ?? 0.0,
      workHoursPerDay: (json['work_hours_per_day'] as num?)?.toDouble() ?? 8.0,
      dateOfJoining: json['date_of_joining'],
      statusCode: json['status']?['code'] ?? 'active',
      statusLabel: json['status']?['label'] ?? 'نشط',
      deviceId: json['device_id'],
      deviceModel: json['device_model'],
      deviceName: json['device_name'],
      isDeviceLocked: json['is_device_locked'] ?? true,
      hasPinConfigured: json['has_pin_configured'] ?? false,
      shift: json['shift'] != null ? ShiftModel.fromJson(json['shift']) : null,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'employee_code': employeeCode,
      'national_id': nationalId,
      'phone': phone,
      'job_title': jobTitle,
      'department': department,
      'salary_type': {
        'code': salaryTypeCode,
        'label': salaryTypeLabel,
      },
      'base_salary': baseSalary,
      'hourly_rate': hourlyRate,
      'effective_hourly_rate': effectiveHourlyRate,
      'work_hours_per_day': workHoursPerDay,
      'date_of_joining': dateOfJoining,
      'status': {
        'code': statusCode,
        'label': statusLabel,
      },
      'device_id': deviceId,
      'device_model': deviceModel,
      'device_name': deviceName,
      'is_device_locked': isDeviceLocked,
      'has_pin_configured': hasPinConfigured,
      'shift': shift?.toJson(),
    };
  }

  @override
  List<Object?> get props => [
        id,
        employeeCode,
        nationalId,
        phone,
        jobTitle,
        department,
        salaryTypeCode,
        salaryTypeLabel,
        baseSalary,
        hourlyRate,
        effectiveHourlyRate,
        workHoursPerDay,
        dateOfJoining,
        statusCode,
        statusLabel,
        deviceId,
        deviceModel,
        deviceName,
        isDeviceLocked,
        hasPinConfigured,
        shift,
      ];
}
