class ApiEndpoints {
  ApiEndpoints._();

  static String? _overrideBaseUrl;

  static void setCustomBaseUrl(String url) {
    var formatted = url.trim();
    if (formatted.isNotEmpty) {
      if (formatted.endsWith('/')) {
        formatted = formatted.substring(0, formatted.length - 1);
      }
      if (!formatted.endsWith('/api/v1') && !formatted.endsWith('/api/v1/')) {
        formatted = '$formatted/api/v1';
      }
      _overrideBaseUrl = formatted;
    }
  }

  static const String defaultBaseUrl = 'http://10.0.2.2:8000/api/v1';

  static String get baseUrl {
    if (_overrideBaseUrl != null && _overrideBaseUrl!.isNotEmpty) {
      return _overrideBaseUrl!;
    }

    const envUrl = String.fromEnvironment('API_BASE_URL');
    if (envUrl.isNotEmpty) {
      return envUrl;
    }

    return defaultBaseUrl;
  }

  // Auth Endpoints
  static const String login = '/auth/login';
  static const String logout = '/auth/logout';
  static const String me = '/auth/me';

  // Attendance Endpoints
  static const String checkIn = '/attendance/check-in';
  static const String checkOut = '/attendance/check-out';
  static const String today = '/attendance/today';
  static const String history = '/attendance/history';
}
