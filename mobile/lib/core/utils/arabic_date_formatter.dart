import 'package:intl/intl.dart';

class ArabicDateFormatter {
  ArabicDateFormatter._();

  static const List<String> arabicDays = [
    'الإثنين',
    'الثلاثاء',
    'الأربعاء',
    'الخميس',
    'الجمعة',
    'السبت',
    'الأحد',
  ];

  static const List<String> arabicMonths = [
    'يناير',
    'فبراير',
    'مارس',
    'أبريل',
    'مايو',
    'يونيو',
    'يوليو',
    'أغسطس',
    'سبتمبر',
    'أكتوبر',
    'نوفمبر',
    'ديسمبر',
  ];

  static String getDayName(DateTime date) {
    return arabicDays[date.weekday - 1];
  }

  static String getMonthName(int month) {
    if (month >= 1 && month <= 12) {
      return arabicMonths[month - 1];
    }
    return '';
  }

  static String formatFullArabicDate(DateTime date) {
    final dayName = getDayName(date);
    final monthName = getMonthName(date.month);
    return '$dayName، ${date.day} $monthName ${date.year}م';
  }

  static String formatTime(DateTime date) {
    return DateFormat('hh:mm a', 'ar').format(date);
  }

  static String formatTimeString(String? timeStr) {
    if (timeStr == null || timeStr.isEmpty) return '--:--';
    try {
      final parts = timeStr.split(':');
      if (parts.length >= 2) {
        int hour = int.parse(parts[0]);
        final minute = parts[1];
        final period = hour >= 12 ? 'م' : 'ص';
        if (hour > 12) hour -= 12;
        if (hour == 0) hour = 12;
        return '$hour:$minute $period';
      }
    } catch (_) {}
    return timeStr;
  }
}
