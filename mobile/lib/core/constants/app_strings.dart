class AppStrings {
  AppStrings._();

  // App General
  static const String appName = 'تطبيق الحضور والغياب لشركة أفق التقنية';
  static const String companyName = 'شركة أفق التقنية';
  static const String appTagline = 'إدارة الحضور والانصراف والرواتب المؤتمتة';

  // Auth Screen
  static const String loginTitle = 'تسجيل الدخول';
  static const String loginSubtitle = 'أدخل بيانات حسابك للمتابعة وإثبات الحضور';
  static const String loginFieldLabel = 'البريد الإلكتروني أو الرقم الوظيفي';
  static const String loginFieldHint = 'مثال: ahmed@altahdir.com أو EMP-1001';
  static const String passwordFieldLabel = 'كلمة المرور';
  static const String passwordFieldHint = '••••••••';
  static const String loginButton = 'دخول النظام';
  static const String deviceBoundNotice = 'جهازك الحالي مقترن بحسابك الوظيفي';
  static const String loggingIn = 'جاري التحقق وتسجيل الدخول...';

  // Home Screen
  static const String greetingMorning = 'صباح الخير';
  static const String greetingEvening = 'مساء الخير';
  static const String liveTimeTitle = 'الوقت الفعلي';
  static const String shiftStatusTitle = 'حالة وردية العمل';
  static const String shiftWindowOpen = 'نافذة التحضير مفتوحة الآن';
  static const String shiftWindowClosed = 'نافذة التحضير مغلقة حالياً';
  static const String gracePeriodText = 'فترة السماح: {min} دقيقة';
  
  // Actions
  static const String checkInAction = 'اضغط لتسجيل الحضور';
  static const String checkOutAction = 'اضغط لتسجيل الانصراف';
  static const String dayCompletedAction = 'تم إكمال دوام اليوم بنجاح';
  static const String biometricPromptReason = 'يرجى تأكيد هويتك عبر البصمة لإتمام تسجيل الحضور والانصراف';
  static const String checkInButtonText = 'تسجيل الحضور';
  static const String checkOutButtonText = 'تسجيل الانصراف';
  static const String alreadyCheckedInAlert = 'لقد قمت بتسجيل الحضور مسبقاً لهذه الوردية بنجاح.';
  static const String alreadyCheckedOutAlert = 'تم تسجيل الانصراف مسبقاً لهذه الوردية.';
  static const String mustCheckInFirstAlert = 'يرجى تسجيل الحضور أولاً قبل تسجيل الانصراف.';
  static const String shiftCompletedAlert = 'تم تسجيل الحضور والانصراف لهذه الوردية بالكامل.';
  static const String confirmCheckOutTitle = 'تأكيد تسجيل الانصراف';
  static const String confirmCheckOutMessage = 'هل أنت متأكد من رغبتك في تسجيل الانصراف وإنهاء الوردية الحالية الآن؟';
  static const String confirmCheckOutAction = 'تأكيد الانصراف الآن';
  static const String onDutyStatus = 'حاضر - جارٍ العمل';
  static const String notCheckedInStatus = 'لم يتم التحضير بعد';
  static const String completedStatus = 'مكتمل (تم الانصراف)';

  // Summary Card
  static const String todaySummaryTitle = 'ملخص دوام اليوم';
  static const String checkInTimeLabel = 'وقت الحضور';
  static const String checkOutTimeLabel = 'وقت الانصراف';
  static const String workingHoursLabel = 'ساعات العمل';
  static const String lateMinutesLabel = 'دقائق التأخير';
  static const String notRecordedYet = 'غير مسجل بعد';

  // History Screen
  static const String historyTitle = 'سجل الحضور والانصراف';
  static const String filterByMonth = 'فلترة حسب الشهر';
  static const String allStatuses = 'جميع الحالات';
  static const String noHistoryFound = 'لا توجد سجلات حضور مسجلة لهذا الشهر';

  // Profile Modal
  static const String profileTitle = 'الملف الوظيفي';
  static const String employeeCode = 'الرقم الوظيفي';
  static const String nationalId = 'الهوية الوطنية';
  static const String jobTitle = 'المسمى الوظيفي';
  static const String department = 'القسم';
  static const String shiftName = 'الوردية';
  static const String deviceModel = 'الجهاز المسجل';
  static const String logoutButton = 'تسجيل الخروج';
  static const String logoutConfirmTitle = 'تأكيد تسجيل الخروج';
  static const String logoutConfirmMessage = 'هل أنت متأكد من رغبتك في تسجيل الخروج من التطبيق؟';
  static const String confirm = 'تأكيد';
  static const String cancel = 'إلغاء';

  // Errors & Alerts
  static const String errorTitle = 'تنبيه';
  static const String successTitle = 'نجاح';
  static const String noInternetError = 'تعذر الاتصال بالخادم. يرجى التحقق من اتصال الإنترنت.';
  static const String biometricNotAvailable = 'ميزة البصمة غير متوفرة أو غير مفعلة على هذا الجهاز.';
  static const String biometricAuthFailed = 'فشلت عملية التحقق من البصمة. يرجى المحاولة مرة أخرى.';

  // Friday & Weekend
  static const String fridayHolidayTitle = 'اليوم الجمعة - إجازة أسبوعية';
  static const String fridayHolidaySubtitle = 'نتمنى لك قضاء عطلة نهاية أسبوع سعيدة وممتعة!';
  static const String fridayHolidayNotice = 'نظام تسجيل الحضور والانصراف متوقف تلقائياً اليوم بمناسبة العطلة الأسبوعية.';
  static const String fridayHolidayBadge = 'عطلة رسمية';
  static const String fridayHolidayButton = 'إجازة أسبوعية';
  static const String fridayHolidayBlockedToast = 'اليوم الجمعة إجازة رسمية، لا يتطلب تسجيل الحضور والانصراف.';
  static const String fridayShiftStatus = 'إجازة الجمعة - لا توجد وردية عمل اليوم';
}
