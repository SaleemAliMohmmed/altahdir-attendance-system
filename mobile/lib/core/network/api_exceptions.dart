import 'package:dio/dio.dart';

class ApiException implements Exception {
  final String message;
  final int? statusCode;
  final dynamic errors;

  ApiException({
    required this.message,
    this.statusCode,
    this.errors,
  });

  factory ApiException.fromDioException(DioException error) {
    String message = 'حدث خطأ في الاتصال بالخادم.';
    int? statusCode = error.response?.statusCode;
    dynamic errors;

    if (error.response?.data != null && error.response?.data is Map<String, dynamic>) {
      final data = error.response!.data as Map<String, dynamic>;
      if (data.containsKey('message') && data['message'] != null) {
        message = data['message'].toString();
      }
      if (data.containsKey('errors') && data['errors'] != null) {
        errors = data['errors'];
        // If errors contains a list of error strings, extract the first message
        if (errors is Map) {
          final firstKey = errors.keys.firstOrNull;
          if (firstKey != null && errors[firstKey] is List && (errors[firstKey] as List).isNotEmpty) {
            message = (errors[firstKey] as List).first.toString();
          }
        }
      }
    } else {
      switch (error.type) {
        case DioExceptionType.connectionTimeout:
        case DioExceptionType.sendTimeout:
        case DioExceptionType.receiveTimeout:
          message = 'انتهت مهلة الاتصال بالخادم. يرجى المحاولة مرة أخرى.';
          break;
        case DioExceptionType.connectionError:
          message = 'تعذر الاتصال بالخادم. يرجى التأكد من تشغيل الخادم والاتصال بالإنترنت.';
          break;
        case DioExceptionType.badResponse:
          if (statusCode == 401) {
            message = 'انتهت صلاحية الجلسة. يرجى إعادة تسجيل الدخول.';
          } else if (statusCode == 403) {
            message = 'ليس لديك الصلاحية لتنفيذ هذا الإجراء أو أن الجهاز غير مطابق.';
          } else if (statusCode == 404) {
            message = 'الخدمة المطلوبة غير متوفرة.';
          } else if (statusCode == 500) {
            message = 'حدث خطأ داخلي في الخادم.';
          }
          break;
        case DioExceptionType.cancel:
          message = 'تم إلغاء الطلب.';
          break;
        default:
          message = 'حدث خطأ غير متوقع في التطبيق.';
          break;
      }
    }

    return ApiException(
      message: message,
      statusCode: statusCode,
      errors: errors,
    );
  }

  @override
  String toString() => message;
}
