import 'package:altahdir_app/core/constants/api_endpoints.dart';
import 'package:altahdir_app/core/network/api_client.dart';
import 'package:altahdir_app/core/services/device_info_service.dart';
import 'package:altahdir_app/features/attendance/data/models/attendance_model.dart';
import 'package:altahdir_app/features/attendance/data/models/today_status_model.dart';

class AttendanceRepository {
  final ApiClient _apiClient;
  final DeviceInfoService _deviceInfoService;

  AttendanceRepository({
    required ApiClient apiClient,
    required DeviceInfoService deviceInfoService,
  })  : _apiClient = apiClient,
        _deviceInfoService = deviceInfoService;

  Future<TodayStatusModel> getTodayStatus() async {
    final response = await _apiClient.get(ApiEndpoints.today);
    final data = response.data['data'] as Map<String, dynamic>;
    return TodayStatusModel.fromJson(data);
  }

  Future<AttendanceModel> checkIn({
    String verificationMethod = 'biometric',
    String? pinCode,
    double? latitude,
    double? longitude,
    String? notes,
  }) async {
    final deviceInfo = await _deviceInfoService.getDeviceInfo();

    final response = await _apiClient.post(
      ApiEndpoints.checkIn,
      data: {
        'verification_method': verificationMethod,
        'device_id': deviceInfo.deviceId,
        'pin_code': pinCode,
        'latitude': latitude,
        'longitude': longitude,
        'notes': notes,
      },
    );

    final data = response.data['data'] as Map<String, dynamic>;
    return AttendanceModel.fromJson(data);
  }

  Future<AttendanceModel> checkOut({
    String verificationMethod = 'biometric',
    double? latitude,
    double? longitude,
    String? notes,
  }) async {
    final deviceInfo = await _deviceInfoService.getDeviceInfo();

    final response = await _apiClient.post(
      ApiEndpoints.checkOut,
      data: {
        'verification_method': verificationMethod,
        'device_id': deviceInfo.deviceId,
        'latitude': latitude,
        'longitude': longitude,
        'notes': notes,
      },
    );

    final data = response.data['data'] as Map<String, dynamic>;
    return AttendanceModel.fromJson(data);
  }

  Future<List<AttendanceModel>> getHistory({
    int? month,
    int? year,
    String? status,
    int perPage = 30,
  }) async {
    final queryParams = <String, dynamic>{
      'per_page': perPage,
    };
    if (month != null) queryParams['month'] = month;
    if (year != null) queryParams['year'] = year;
    if (status != null && status.isNotEmpty) queryParams['status'] = status;

    final response = await _apiClient.get(
      ApiEndpoints.history,
      queryParameters: queryParams,
    );

    final items = response.data['data']['items'] as List<dynamic>;
    return items.map((e) => AttendanceModel.fromJson(e as Map<String, dynamic>)).toList();
  }
}
