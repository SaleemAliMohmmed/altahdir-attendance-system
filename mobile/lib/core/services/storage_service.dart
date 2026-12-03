import 'dart:convert';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

class StorageService {
  final FlutterSecureStorage _storage;

  StorageService({FlutterSecureStorage? storage})
      : _storage = storage ??
            const FlutterSecureStorage(
              aOptions: AndroidOptions(encryptedSharedPreferences: true),
              iOptions: IOSOptions(accessibility: KeychainAccessibility.first_unlock),
            );

  static const String _keyToken = 'auth_token';
  static const String _keyUser = 'cached_user';
  static const String _keyDeviceId = 'custom_device_id';
  static const String _keyServerUrl = 'custom_server_url';
  static const String _keyBiometricEnabled = 'biometric_enabled';
  static const String _keyBiometricLogin = 'biometric_login';
  static const String _keyBiometricPassword = 'biometric_password';

  // Biometric Credentials & Preference
  Future<void> saveBiometricCredentials({
    required String login,
    required String password,
  }) async {
    await _storage.write(key: _keyBiometricLogin, value: login);
    await _storage.write(key: _keyBiometricPassword, value: password);
    await _storage.write(key: _keyBiometricEnabled, value: 'true');
  }

  Future<Map<String, String>?> getBiometricCredentials() async {
    final login = await _storage.read(key: _keyBiometricLogin);
    final password = await _storage.read(key: _keyBiometricPassword);
    if (login != null && login.isNotEmpty && password != null && password.isNotEmpty) {
      return {'login': login, 'password': password};
    }
    return null;
  }

  Future<bool> isBiometricEnabled() async {
    final enabled = await _storage.read(key: _keyBiometricEnabled);
    return enabled == 'true';
  }

  Future<void> setBiometricEnabled(bool enabled) async {
    await _storage.write(key: _keyBiometricEnabled, value: enabled ? 'true' : 'false');
    if (!enabled) {
      await _storage.delete(key: _keyBiometricLogin);
      await _storage.delete(key: _keyBiometricPassword);
    }
  }

  Future<void> clearBiometricCredentials() async {
    await _storage.delete(key: _keyBiometricLogin);
    await _storage.delete(key: _keyBiometricPassword);
    await _storage.write(key: _keyBiometricEnabled, value: 'false');
  }

  // Server URL Configuration
  Future<void> saveServerUrl(String url) async {
    await _storage.write(key: _keyServerUrl, value: url);
  }

  Future<String?> getServerUrl() async {
    return await _storage.read(key: _keyServerUrl);
  }

  // Token Management
  Future<void> saveToken(String token) async {
    await _storage.write(key: _keyToken, value: token);
  }

  Future<String?> getToken() async {
    return await _storage.read(key: _keyToken);
  }

  Future<void> deleteToken() async {
    await _storage.delete(key: _keyToken);
  }

  // Cached User Profile
  Future<void> saveUser(Map<String, dynamic> userMap) async {
    await _storage.write(key: _keyUser, value: jsonEncode(userMap));
  }

  Future<Map<String, dynamic>?> getUser() async {
    final str = await _storage.read(key: _keyUser);
    if (str != null && str.isNotEmpty) {
      try {
        return jsonDecode(str) as Map<String, dynamic>;
      } catch (_) {
        return null;
      }
    }
    return null;
  }

  Future<void> deleteUser() async {
    await _storage.delete(key: _keyUser);
  }

  // Fallback persistent device ID
  Future<void> saveDeviceId(String id) async {
    await _storage.write(key: _keyDeviceId, value: id);
  }

  Future<String?> getDeviceId() async {
    return await _storage.read(key: _keyDeviceId);
  }

  Future<void> clearAll() async {
    await _storage.deleteAll();
  }
}
