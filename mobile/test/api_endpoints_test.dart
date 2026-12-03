import 'package:altahdir_app/core/constants/api_endpoints.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  group('ApiEndpoints.setCustomBaseUrl', () {
    test('appends /api/v1 to a bare server address', () {
      ApiEndpoints.setCustomBaseUrl('https://hr.example.com');
      expect(ApiEndpoints.baseUrl, 'https://hr.example.com/api/v1');
    });

    test('strips a trailing slash before appending', () {
      ApiEndpoints.setCustomBaseUrl('https://hr.example.com/');
      expect(ApiEndpoints.baseUrl, 'https://hr.example.com/api/v1');
    });

    test('keeps a URL that already ends with /api/v1', () {
      ApiEndpoints.setCustomBaseUrl('  https://hr.example.com/api/v1  ');
      expect(ApiEndpoints.baseUrl, 'https://hr.example.com/api/v1');
    });

    test('ignores an empty value', () {
      ApiEndpoints.setCustomBaseUrl('https://hr.example.com');
      ApiEndpoints.setCustomBaseUrl('   ');
      expect(ApiEndpoints.baseUrl, 'https://hr.example.com/api/v1');
    });
  });
}
