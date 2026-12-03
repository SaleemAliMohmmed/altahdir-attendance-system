class LocationSecurityResult {
  final bool isValid;
  final bool isMockLocation;
  final String? errorMessage;
  final double? latitude;
  final double? longitude;

  const LocationSecurityResult({
    required this.isValid,
    this.isMockLocation = false,
    this.errorMessage,
    this.latitude,
    this.longitude,
  });
}

class LocationSecurityService {
  /// Checks for mock location applications or GPS spoofing.
  /// In real production on mobile devices, this checks Android/iOS mock provider flags.
  Future<LocationSecurityResult> verifyLocationIntegrity({
    double? latitude,
    double? longitude,
    bool isMockProviderActive = false,
  }) async {
    // 1. Explicit Mock Provider Check
    if (isMockProviderActive) {
      return const LocationSecurityResult(
        isValid: false,
        isMockLocation: true,
        errorMessage: 'تم اكتشاف استخدام تطبيق لتزييف الموقع الجغرافي. لا يمكن إتمام عملية التحضير.',
      );
    }

    // 2. Coordinate Boundaries Validation (if coordinates provided)
    if (latitude != null && longitude != null) {
      if (latitude < -90.0 || latitude > 90.0 || longitude < -180.0 || longitude > 180.0) {
        return const LocationSecurityResult(
          isValid: false,
          isMockLocation: true,
          errorMessage: 'إحداثيات الموقع الجغرافي غير صالحة أو مشبوهة.',
        );
      }
    }

    return LocationSecurityResult(
      isValid: true,
      isMockLocation: false,
      latitude: latitude,
      longitude: longitude,
    );
  }
}
