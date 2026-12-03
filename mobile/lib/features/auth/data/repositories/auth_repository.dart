import 'package:altahdir_app/core/constants/api_endpoints.dart';
import 'package:altahdir_app/core/network/api_client.dart';
import 'package:altahdir_app/core/services/device_info_service.dart';
import 'package:altahdir_app/core/services/storage_service.dart';
import 'package:altahdir_app/features/auth/data/models/user_model.dart';

class AuthRepository {
  final ApiClient _apiClient;
  final StorageService _storageService;
  final DeviceInfoService _deviceInfoService;

  AuthRepository({
    required ApiClient apiClient,
    required StorageService storageService,
    required DeviceInfoService deviceInfoService,
  })  : _apiClient = apiClient,
        _storageService = storageService,
        _deviceInfoService = deviceInfoService;

  Future<UserModel> login({
    required String login,
    required String password,
  }) async {
    final deviceInfo = await _deviceInfoService.getDeviceInfo();

    final response = await _apiClient.post(
      ApiEndpoints.login,
      data: {
        'login': login.trim(),
        'password': password,
        'device_id': deviceInfo.deviceId,
        'device_model': deviceInfo.deviceModel,
        'device_name': deviceInfo.deviceName,
      },
    );

    final data = response.data['data'];
    final token = data['token'] as String;
    final userMap = data['user'] as Map<String, dynamic>;

    await _storageService.saveToken(token);
    await _storageService.saveUser(userMap);
    await _storageService.saveDeviceId(deviceInfo.deviceId);

    // If biometric is enabled, keep stored credentials fresh
    if (await _storageService.isBiometricEnabled()) {
      await _storageService.saveBiometricCredentials(
        login: login.trim(),
        password: password,
      );
    }

    return UserModel.fromJson(userMap);
  }

  Future<UserModel> biometricLogin() async {
    final credentials = await _storageService.getBiometricCredentials();
    if (credentials == null) {
      throw Exception('لم يتم تفعيل الدخول بالبصمة على هذا الجهاز بعد.');
    }
    return await login(
      login: credentials['login']!,
      password: credentials['password']!,
    );
  }

  StorageService get storageService => _storageService;

  Future<void> logout() async {
    try {
      await _apiClient.post(ApiEndpoints.logout);
    } catch (_) {
      // Ignore network errors on logout to allow local session clearance
    } finally {
      await _storageService.deleteToken();
      await _storageService.deleteUser();
    }
  }

  Future<UserModel?> getProfile() async {
    final token = await _storageService.getToken();
    if (token == null || token.isEmpty) return null;

    try {
      final response = await _apiClient.get(ApiEndpoints.me);
      final userMap = response.data['data'] as Map<String, dynamic>;
      await _storageService.saveUser(userMap);
      return UserModel.fromJson(userMap);
    } catch (_) {
      // Fallback to cached user if network temporarily unavailable
      final cachedUser = await _storageService.getUser();
      if (cachedUser != null) {
        return UserModel.fromJson(cachedUser);
      }
      rethrow;
    }
  }

  Future<bool> hasSavedToken() async {
    final token = await _storageService.getToken();
    return token != null && token.isNotEmpty;
  }
}
