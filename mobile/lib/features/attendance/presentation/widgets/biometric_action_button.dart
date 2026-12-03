import 'package:altahdir_app/core/constants/app_colors.dart';
import 'package:altahdir_app/core/constants/app_strings.dart';
import 'package:altahdir_app/core/services/location_security_service.dart';
import 'package:altahdir_app/core/utils/arabic_date_formatter.dart';
import 'package:altahdir_app/core/utils/ui_helpers.dart';
import 'package:altahdir_app/features/attendance/data/models/today_status_model.dart';
import 'package:altahdir_app/features/attendance/presentation/bloc/attendance_bloc.dart';
import 'package:altahdir_app/features/attendance/presentation/bloc/attendance_event.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_bloc/flutter_bloc.dart';

class BiometricActionButton extends StatefulWidget {
  final TodayStatusModel? todayStatus;
  final bool isLoading;
  final bool isFriday;

  const BiometricActionButton({
    super.key,
    required this.todayStatus,
    this.isLoading = false,
    this.isFriday = false,
  });

  @override
  State<BiometricActionButton> createState() => _BiometricActionButtonState();
}

class _BiometricActionButtonState extends State<BiometricActionButton>
    with SingleTickerProviderStateMixin {
  final _locationSecurityService = LocationSecurityService();
  late AnimationController _pulseController;
  late Animation<double> _pulseAnimation;

  @override
  void initState() {
    super.initState();
    _pulseController = AnimationController(
      vsync: this,
      duration: const Duration(seconds: 2),
    )..repeat(reverse: true);
    _pulseAnimation = Tween<double>(begin: 1.0, end: 1.04).animate(
      CurvedAnimation(parent: _pulseController, curve: Curves.easeInOut),
    );
  }

  @override
  void dispose() {
    _pulseController.dispose();
    super.dispose();
  }

  /// Handle Check-In tap with comprehensive validations
  Future<void> _handleCheckIn() async {
    HapticFeedback.mediumImpact();

    if (widget.isFriday) {
      UiHelpers.showInfoToast(AppStrings.fridayHolidayBlockedToast);
      return;
    }

    final status = widget.todayStatus;
    final isWorking = status?.isCurrentlyWorking ?? false;
    final isCompleted = status?.isCompleted ?? false;
    final hasCheckedIn = status?.hasCheckedIn ?? false;
    final hasCheckedOut = status?.hasCheckedOut ?? false;

    // 1. If shift is completed (both checked in and checked out)
    if (isCompleted || (hasCheckedIn && hasCheckedOut)) {
      UiHelpers.showWarningDialog(
        context: context,
        title: 'الوردية مكتملة',
        message: AppStrings.shiftCompletedAlert,
      );
      return;
    }

    // 2. If already checked in and currently on duty
    if (isWorking || (hasCheckedIn && !hasCheckedOut)) {
      final timeStr = ArabicDateFormatter.formatTimeString(status?.checkInTime);
      UiHelpers.showWarningDialog(
        context: context,
        title: 'حضور مسجل مسبقاً',
        message: 'لقد قمت بتسجيل الحضور مسبقاً لهذه الوردية${timeStr.isNotEmpty ? ' (الساعة $timeStr)' : ''}.\n\nأنت الآن في وضع العمل النشط.',
      );
      return;
    }

    // 3. Security & GPS Spoofing Verification
    final locationSecurity = await _locationSecurityService.verifyLocationIntegrity(
      latitude: 24.7136,
      longitude: 46.6753,
    );

    if (!locationSecurity.isValid) {
      if (mounted) {
        UiHelpers.showErrorDialog(
          context: context,
          title: 'تنبيه أمان الموقع',
          message: locationSecurity.errorMessage ??
              'تم اكتشاف استخدام تطبيق لتزييف الموقع الجغرافي. لا يمكن إتمام عملية التحضير.',
        );
      }
      return;
    }

    if (!mounted) return;

    // 4. Dispatch Check-in Event
    context.read<AttendanceBloc>().add(
          CheckInRequestedEvent(
            verificationMethod: 'button',
            latitude: locationSecurity.latitude,
            longitude: locationSecurity.longitude,
          ),
        );
  }

  /// Handle Check-Out tap with confirmation modal and validations
  Future<void> _handleCheckOut() async {
    HapticFeedback.mediumImpact();

    if (widget.isFriday) {
      UiHelpers.showInfoToast(AppStrings.fridayHolidayBlockedToast);
      return;
    }

    final status = widget.todayStatus;
    final isWorking = status?.isCurrentlyWorking ?? false;
    final isCompleted = status?.isCompleted ?? false;
    final hasCheckedIn = status?.hasCheckedIn ?? false;
    final hasCheckedOut = status?.hasCheckedOut ?? false;

    // 1. If not checked in yet
    if (!hasCheckedIn && !isWorking) {
      UiHelpers.showWarningDialog(
        context: context,
        title: 'تنبيه تسجيل الانصراف',
        message: AppStrings.mustCheckInFirstAlert,
      );
      return;
    }

    // 2. If already checked out
    if (isCompleted || (hasCheckedIn && hasCheckedOut)) {
      final timeStr = ArabicDateFormatter.formatTimeString(status?.checkOutTime);
      UiHelpers.showWarningDialog(
        context: context,
        title: 'انصراف مسجل مسبقاً',
        message: 'تم تسجيل الانصراف مسبقاً لهذه الوردية${timeStr.isNotEmpty ? ' (الساعة $timeStr)' : ''}.\n\nشكراً لجهودك اليوم!',
      );
      return;
    }

    // 3. Ask for Confirmation before Check-out to prevent accidental taps
    final confirmed = await _showCheckOutConfirmationModal(status);
    if (confirmed != true) return;

    // 4. Security & GPS Spoofing Verification
    final locationSecurity = await _locationSecurityService.verifyLocationIntegrity(
      latitude: 24.7136,
      longitude: 46.6753,
    );

    if (!locationSecurity.isValid) {
      if (mounted) {
        UiHelpers.showErrorDialog(
          context: context,
          title: 'تنبيه أمان الموقع',
          message: locationSecurity.errorMessage ??
              'تم اكتشاف استخدام تطبيق لتزييف الموقع الجغرافي. لا يمكن إتمام عملية الانصراف.',
        );
      }
      return;
    }

    if (!mounted) return;

    // 5. Dispatch Check-out Event
    context.read<AttendanceBloc>().add(
          CheckOutRequestedEvent(
            verificationMethod: 'button',
            latitude: locationSecurity.latitude,
            longitude: locationSecurity.longitude,
          ),
        );
  }

  /// Show detailed confirmation sheet before executing checkout
  Future<bool?> _showCheckOutConfirmationModal(TodayStatusModel? status) {
    final checkInTime = ArabicDateFormatter.formatTimeString(status?.checkInTime);
    final workingHours = status?.currentWorkingHours ?? 0.0;
    final periodName = status?.activePeriod?.name ?? status?.shift?.name ?? 'الوردية الحالية';

    return showModalBottomSheet<bool>(
      context: context,
      backgroundColor: Colors.transparent,
      isScrollControlled: true,
      builder: (ctx) {
        return Container(
          padding: const EdgeInsets.all(24),
          decoration: const BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.vertical(top: Radius.circular(28)),
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Center(
                child: Container(
                  width: 44,
                  height: 5,
                  decoration: BoxDecoration(
                    color: Colors.grey.shade300,
                    borderRadius: BorderRadius.circular(10),
                  ),
                ),
              ),
              const SizedBox(height: 20),
              Row(
                children: [
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: AppColors.warning.withValues(alpha: 0.12),
                      shape: BoxShape.circle,
                    ),
                    child: const Icon(Icons.logout_rounded, color: AppColors.warning, size: 28),
                  ),
                  const SizedBox(width: 14),
                  const Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          AppStrings.confirmCheckOutTitle,
                          style: TextStyle(
                            fontSize: 18,
                            fontWeight: FontWeight.bold,
                            color: AppColors.textPrimary,
                          ),
                        ),
                        SizedBox(height: 2),
                        Text(
                          'يرجى تأكيد إنهاء الوردية وتسجيل موعد الانصراف',
                          style: TextStyle(
                            fontSize: 12,
                            color: AppColors.textSecondary,
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 20),
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: AppColors.background,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(color: AppColors.divider),
                ),
                child: Column(
                  children: [
                    _buildModalMetricRow('الوردية / الفترة:', periodName, isBold: true),
                    const Divider(height: 16),
                    _buildModalMetricRow('وقت الحضور المسجل:', checkInTime.isNotEmpty ? checkInTime : 'غير محدد'),
                    const Divider(height: 16),
                    _buildModalMetricRow('ساعات العمل المحتسبة:', '$workingHours ساعة'),
                  ],
                ),
              ),
              const SizedBox(height: 24),
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton(
                      style: OutlinedButton.styleFrom(
                        padding: const EdgeInsets.symmetric(vertical: 14),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                        side: const BorderSide(color: AppColors.divider),
                      ),
                      onPressed: () => Navigator.of(ctx).pop(false),
                      child: const Text('تراجع', style: TextStyle(fontWeight: FontWeight.bold, color: AppColors.textSecondary)),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    flex: 2,
                    child: ElevatedButton(
                      style: ElevatedButton.styleFrom(
                        padding: const EdgeInsets.symmetric(vertical: 14),
                        backgroundColor: AppColors.warning,
                        foregroundColor: Colors.white,
                        elevation: 2,
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                      ),
                      onPressed: () => Navigator.of(ctx).pop(true),
                      child: const Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Icon(Icons.check_circle_outline, size: 18),
                          SizedBox(width: 8),
                          Text(AppStrings.confirmCheckOutAction, style: TextStyle(fontWeight: FontWeight.bold)),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 8),
            ],
          ),
        );
      },
    );
  }

  Widget _buildModalMetricRow(String label, String value, {bool isBold = false}) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(label, style: const TextStyle(fontSize: 13, color: AppColors.textSecondary)),
        Text(
          value,
          style: TextStyle(
            fontSize: 13,
            fontWeight: isBold ? FontWeight.bold : FontWeight.w600,
            color: AppColors.textPrimary,
          ),
        ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final status = widget.todayStatus;
    final isWorking = status?.isCurrentlyWorking ?? false;
    final isCompleted = status?.isCompleted ?? false;
    final hasCheckedIn = status?.hasCheckedIn ?? false;
    final hasCheckedOut = status?.hasCheckedOut ?? false;
    final isFriday = widget.isFriday;

    // Check-in state
    final bool checkInDone = hasCheckedIn || isWorking || isCompleted;
    // Check-out state
    final bool checkOutDone = isCompleted || (hasCheckedIn && hasCheckedOut);

    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: AppColors.card,
        borderRadius: BorderRadius.circular(24),
        border: Border.all(color: AppColors.divider),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.03),
            blurRadius: 16,
            offset: const Offset(0, 6),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // Section Title & Status Indicator
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Row(
                children: [
                  Icon(Icons.touch_app_rounded, color: AppColors.primary, size: 20),
                  SizedBox(width: 8),
                  Text(
                    'لوحة التحضير الفوري',
                    style: TextStyle(
                      fontWeight: FontWeight.bold,
                      fontSize: 15,
                      color: AppColors.textPrimary,
                    ),
                  ),
                ],
              ),
              _buildDutyStatusBadge(isFriday, checkInDone, isWorking, checkOutDone),
            ],
          ),
          const SizedBox(height: 18),

          // Dual Action Controls
          if (isFriday) ...[
            _buildFridayNoticeBanner(),
          ] else ...[
            Row(
              children: [
                // 1. Check-In Button Card
                Expanded(
                  child: _buildCheckInCard(
                    isDone: checkInDone,
                    isWorking: isWorking,
                    isCompleted: isCompleted,
                    checkInTime: status?.checkInTime,
                  ),
                ),
                const SizedBox(width: 14),

                // 2. Check-Out Button Card
                Expanded(
                  child: _buildCheckOutCard(
                    isDone: checkOutDone,
                    isWorking: isWorking,
                    checkOutTime: status?.checkOutTime,
                    canCheckOut: isWorking,
                  ),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildDutyStatusBadge(bool isFriday, bool checkInDone, bool isWorking, bool checkOutDone) {
    if (isFriday) {
      return Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
        decoration: BoxDecoration(
          color: const Color(0xFF0F766E).withValues(alpha: 0.1),
          borderRadius: BorderRadius.circular(20),
        ),
        child: const Text(
          'عطلة الجمعة',
          style: TextStyle(color: Color(0xFF0F766E), fontSize: 11, fontWeight: FontWeight.bold),
        ),
      );
    }

    if (checkOutDone) {
      return Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
        decoration: BoxDecoration(
          color: const Color(0xFFF1F5F9),
          borderRadius: BorderRadius.circular(20),
        ),
        child: const Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(Icons.check_circle_rounded, color: Color(0xFF475569), size: 12),
            SizedBox(width: 4),
            Text(
              'الوردية مكتملة',
              style: TextStyle(color: Color(0xFF334155), fontSize: 11, fontWeight: FontWeight.bold),
            ),
          ],
        ),
      );
    }

    if (isWorking) {
      return Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
        decoration: BoxDecoration(
          color: AppColors.warningLight,
          borderRadius: BorderRadius.circular(20),
          border: Border.all(color: AppColors.warning.withValues(alpha: 0.3)),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 6,
              height: 6,
              decoration: const BoxDecoration(
                color: AppColors.warning,
                shape: BoxShape.circle,
              ),
            ),
            const SizedBox(width: 6),
            const Text(
              'حاضر - جارٍ العمل',
              style: TextStyle(color: AppColors.warning, fontSize: 11, fontWeight: FontWeight.bold),
            ),
          ],
        ),
      );
    }

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(
        color: AppColors.primaryLight,
        borderRadius: BorderRadius.circular(20),
      ),
      child: const Text(
        'متاح للتحضير',
        style: TextStyle(color: AppColors.primaryDark, fontSize: 11, fontWeight: FontWeight.bold),
      ),
    );
  }

  Widget _buildFridayNoticeBanner() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: const Color(0xFF0F766E).withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFF0F766E).withValues(alpha: 0.2)),
      ),
      child: const Row(
        children: [
          Icon(Icons.weekend_rounded, color: Color(0xFF0F766E), size: 28),
          SizedBox(width: 12),
          Expanded(
            child: Text(
              'نظام تسجيل الحضور والانصراف معطل تلقائياً اليوم بمناسبة إجازة الجمعة الأسبوعية.',
              style: TextStyle(
                fontSize: 12,
                color: Color(0xFF0F766E),
                fontWeight: FontWeight.w600,
                height: 1.4,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildCheckInCard({
    required bool isDone,
    required bool isWorking,
    required bool isCompleted,
    String? checkInTime,
  }) {
    final timeFormatted = ArabicDateFormatter.formatTimeString(checkInTime);
    final isActionable = !isDone && !widget.isLoading;

    Widget cardContent = Container(
      padding: const EdgeInsets.symmetric(vertical: 20, horizontal: 14),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(20),
        gradient: isActionable
            ? AppColors.primaryGradient
            : null,
        color: !isActionable
            ? (isDone ? AppColors.primaryLight.withValues(alpha: 0.6) : Colors.grey.shade100)
            : null,
        border: Border.all(
          color: isDone ? AppColors.primary.withValues(alpha: 0.3) : Colors.transparent,
          width: 1.5,
        ),
        boxShadow: isActionable
            ? [
                BoxShadow(
                  color: AppColors.primary.withValues(alpha: 0.35),
                  blurRadius: 16,
                  offset: const Offset(0, 6),
                ),
              ]
            : null,
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: isActionable
                  ? Colors.white.withValues(alpha: 0.2)
                  : (isDone ? AppColors.primary.withValues(alpha: 0.15) : Colors.grey.shade200),
              shape: BoxShape.circle,
            ),
            child: Icon(
              isDone ? Icons.check_circle_rounded : Icons.login_rounded,
              color: isActionable ? Colors.white : (isDone ? AppColors.primaryDark : Colors.grey.shade500),
              size: 28,
            ),
          ),
          const SizedBox(height: 10),
          Text(
            isDone ? 'تم التحضير' : 'تسجيل الحضور',
            style: TextStyle(
              color: isActionable ? Colors.white : (isDone ? AppColors.primaryDark : Colors.grey.shade700),
              fontWeight: FontWeight.bold,
              fontSize: 14,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            isDone
                ? (timeFormatted.isNotEmpty ? timeFormatted : 'تم بنجاح')
                : 'اضغط للتحضير',
            style: TextStyle(
              color: isActionable
                  ? Colors.white.withValues(alpha: 0.85)
                  : (isDone ? AppColors.primaryDark.withValues(alpha: 0.8) : Colors.grey.shade500),
              fontSize: 11,
              fontWeight: isDone ? FontWeight.bold : FontWeight.normal,
            ),
          ),
        ],
      ),
    );

    if (isActionable) {
      cardContent = ScaleTransition(
        scale: _pulseAnimation,
        child: cardContent,
      );
    }

    return Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: widget.isLoading ? null : _handleCheckIn,
        borderRadius: BorderRadius.circular(20),
        child: cardContent,
      ),
    );
  }

  Widget _buildCheckOutCard({
    required bool isDone,
    required bool isWorking,
    required bool canCheckOut,
    String? checkOutTime,
  }) {
    final timeFormatted = ArabicDateFormatter.formatTimeString(checkOutTime);
    final isActionable = isWorking && !isDone && !widget.isLoading;

    Widget cardContent = Container(
      padding: const EdgeInsets.symmetric(vertical: 20, horizontal: 14),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(20),
        gradient: isActionable
            ? AppColors.checkOutGradient
            : null,
        color: !isActionable
            ? (isDone ? const Color(0xFFFEF3C7).withValues(alpha: 0.6) : Colors.grey.shade100)
            : null,
        border: Border.all(
          color: isDone ? AppColors.warning.withValues(alpha: 0.4) : Colors.transparent,
          width: 1.5,
        ),
        boxShadow: isActionable
            ? [
                BoxShadow(
                  color: AppColors.warning.withValues(alpha: 0.35),
                  blurRadius: 16,
                  offset: const Offset(0, 6),
                ),
              ]
            : null,
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: isActionable
                  ? Colors.white.withValues(alpha: 0.2)
                  : (isDone ? AppColors.warning.withValues(alpha: 0.15) : Colors.grey.shade200),
              shape: BoxShape.circle,
            ),
            child: Icon(
              isDone ? Icons.check_circle_rounded : Icons.logout_rounded,
              color: isActionable ? Colors.white : (isDone ? AppColors.warning : Colors.grey.shade400),
              size: 28,
            ),
          ),
          const SizedBox(height: 10),
          Text(
            isDone ? 'تم الانصراف' : 'تسجيل الانصراف',
            style: TextStyle(
              color: isActionable ? Colors.white : (isDone ? AppColors.warning : Colors.grey.shade700),
              fontWeight: FontWeight.bold,
              fontSize: 14,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            isDone
                ? (timeFormatted.isNotEmpty ? timeFormatted : 'تم بنجاح')
                : (isWorking ? 'إنهاء الوردية' : 'يتطلب الحضور أولاً'),
            style: TextStyle(
              color: isActionable
                  ? Colors.white.withValues(alpha: 0.85)
                  : (isDone ? AppColors.warning.withValues(alpha: 0.8) : Colors.grey.shade400),
              fontSize: 11,
              fontWeight: isDone ? FontWeight.bold : FontWeight.normal,
            ),
          ),
        ],
      ),
    );

    if (isActionable) {
      cardContent = ScaleTransition(
        scale: _pulseAnimation,
        child: cardContent,
      );
    }

    return Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: widget.isLoading ? null : _handleCheckOut,
        borderRadius: BorderRadius.circular(20),
        child: cardContent,
      ),
    );
  }
}
