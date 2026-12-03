import 'dart:io';
import 'package:device_info_plus/device_info_plus.dart';
import 'package:flutter/foundation.dart';

class DeviceInfo {
  final String deviceId;
  final String deviceModel;
  final String deviceName;

  DeviceInfo({
    required this.deviceId,
    required this.deviceModel,
    required this.deviceName,
  });
}

class DeviceInfoService {
  final DeviceInfoPlugin _deviceInfoPlugin;

  DeviceInfoService({DeviceInfoPlugin? deviceInfoPlugin})
      : _deviceInfoPlugin = deviceInfoPlugin ?? DeviceInfoPlugin();

  Future<DeviceInfo> getDeviceInfo() async {
    try {
      if (kIsWeb) {
        final webInfo = await _deviceInfoPlugin.webBrowserInfo;
        return DeviceInfo(
          deviceId: 'WEB-${webInfo.userAgent.hashCode}',
          deviceModel: webInfo.browserName.name,
          deviceName: webInfo.platform ?? 'Web Browser',
        );
      }

      if (Platform.isAndroid) {
        final androidInfo = await _deviceInfoPlugin.androidInfo;
        return DeviceInfo(
          deviceId: androidInfo.id.isNotEmpty ? androidInfo.id : 'ANDROID-${androidInfo.serialNumber}',
          deviceModel: androidInfo.model,
          deviceName: '${androidInfo.brand} ${androidInfo.model}',
        );
      }

      if (Platform.isIOS) {
        final iosInfo = await _deviceInfoPlugin.iosInfo;
        return DeviceInfo(
          deviceId: iosInfo.identifierForVendor ?? 'IOS-UUID-${iosInfo.name.hashCode}',
          deviceModel: iosInfo.utsname.machine,
          deviceName: iosInfo.name,
        );
      }

      if (Platform.isWindows) {
        final winInfo = await _deviceInfoPlugin.windowsInfo;
        return DeviceInfo(
          deviceId: winInfo.deviceId,
          deviceModel: winInfo.computerName,
          deviceName: 'Windows ${winInfo.computerName}',
        );
      }
    } catch (_) {
      // Fallback in case of permissions or platform restriction
    }

    return DeviceInfo(
      deviceId: 'DEVICE-UNKNOWN-UUID',
      deviceModel: 'Generic Model',
      deviceName: 'Mobile Device',
    );
  }
}
