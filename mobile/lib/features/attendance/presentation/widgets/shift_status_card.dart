import 'package:altahdir_app/core/constants/app_colors.dart';
import 'package:altahdir_app/core/constants/app_strings.dart';
import 'package:altahdir_app/core/utils/arabic_date_formatter.dart';
import 'package:altahdir_app/features/attendance/data/models/period_model.dart';
import 'package:altahdir_app/features/attendance/data/models/shift_model.dart';
import 'package:flutter/material.dart';

class ShiftStatusCard extends StatelessWidget {
  final ShiftModel? shift;
  final List<PeriodModel> periods;
  final PeriodModel? activePeriod;
  final bool hasCheckedIn;
  final bool hasCheckedOut;
  final bool isFriday;

  const ShiftStatusCard({
    super.key,
    required this.shift,
    this.periods = const [],
    this.activePeriod,
    required this.hasCheckedIn,
    required this.hasCheckedOut,
    this.isFriday = false,
  });

  @override
  Widget build(BuildContext context) {
    if (isFriday) {
      return Container(
        padding: const EdgeInsets.all(18),
        decoration: BoxDecoration(
          color: AppColors.card,
          borderRadius: BorderRadius.circular(18),
          border: Border.all(color: AppColors.divider),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.02),
              blurRadius: 10,
              offset: const Offset(0, 4),
            ),
          ],
        ),
        child: Row(
          children: [
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: const Color(0xFF0F766E).withValues(alpha: 0.1),
                shape: BoxShape.circle,
              ),
              child: const Icon(
                Icons.event_busy_rounded,
                color: Color(0xFF0F766E),
                size: 22,
              ),
            ),
            const SizedBox(width: 12),
            const Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    AppStrings.fridayShiftStatus,
                    style: TextStyle(
                      fontWeight: FontWeight.bold,
                      fontSize: 14,
                      color: AppColors.textPrimary,
                    ),
                  ),
                  SizedBox(height: 2),
                  Text(
                    'الدوام يستأنف يوم السبت وفق المواعيد المحددة',
                    style: TextStyle(
                      fontSize: 12,
                      color: AppColors.textSecondary,
                    ),
                  ),
                ],
              ),
            ),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
              decoration: BoxDecoration(
                color: const Color(0xFF0F766E).withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(20),
              ),
              child: const Text(
                AppStrings.fridayHolidayBadge,
                style: TextStyle(
                  color: Color(0xFF0F766E),
                  fontSize: 11,
                  fontWeight: FontWeight.bold,
                ),
              ),
            ),
          ],
        ),
      );
    }

    if (shift == null && periods.isEmpty) {
      return Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: AppColors.card,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: AppColors.divider),
        ),
        child: const Center(
          child: Text('لم يتم تحديد وردية عمل نشطة'),
        ),
      );
    }

    final targetShiftName = activePeriod?.name ?? shift?.name ?? 'الوردية الحالية';
    final isWindowOpen = activePeriod?.isCheckInOpen ?? (shift?.isAttendanceOpen ?? false);

    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: AppColors.card,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: AppColors.divider),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.02),
            blurRadius: 10,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Row(
                  children: [
                    const Icon(Icons.access_time_filled, color: AppColors.primary, size: 20),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        targetShiftName,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              // Badge status
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: isWindowOpen ? AppColors.primaryLight : AppColors.errorLight,
                  borderRadius: BorderRadius.circular(20),
                ),
                child: Text(
                  isWindowOpen ? AppStrings.shiftWindowOpen : AppStrings.shiftWindowClosed,
                  style: TextStyle(
                    color: isWindowOpen ? AppColors.primaryDark : AppColors.error,
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ),
            ],
          ),

          // Multi-Period indicators if multiple periods exist
          if (periods.length > 1) ...[
            const SizedBox(height: 14),
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: AppColors.background,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: AppColors.divider),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text(
                    'فترات دوام اليوم:',
                    style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: AppColors.textSecondary),
                  ),
                  const SizedBox(height: 8),
                  ...periods.map((p) => _buildPeriodRow(p)),
                ],
              ),
            ),
          ],

          const SizedBox(height: 14),
          const Divider(height: 1, color: AppColors.divider),
          const SizedBox(height: 14),
          Row(
            children: [
              Expanded(
                child: _buildTimeColumn(
                  context,
                  title: 'بداية الدوام',
                  time: ArabicDateFormatter.formatTimeString(activePeriod?.startTime ?? shift?.startTime ?? ''),
                  icon: Icons.login,
                ),
              ),
              Container(width: 1, height: 32, color: AppColors.divider),
              Expanded(
                child: _buildTimeColumn(
                  context,
                  title: 'نهاية الدوام',
                  time: ArabicDateFormatter.formatTimeString(activePeriod?.endTime ?? shift?.endTime ?? ''),
                  icon: Icons.logout,
                ),
              ),
              Container(width: 1, height: 32, color: AppColors.divider),
              Expanded(
                child: _buildTimeColumn(
                  context,
                  title: 'سماح التأخير',
                  time: '${activePeriod?.gracePeriodMinutes ?? shift?.gracePeriodMinutes ?? 15} دقيقة',
                  icon: Icons.timer_outlined,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildPeriodRow(PeriodModel p) {
    Color badgeBg;
    Color badgeText;
    String badgeLabel;

    if (p.isCheckedOut) {
      badgeBg = const Color(0xFFE2E8F0);
      badgeText = const Color(0xFF334155);
      badgeLabel = 'مكتملة';
    } else if (p.isCheckedIn) {
      badgeBg = AppColors.warningLight;
      badgeText = AppColors.warning;
      badgeLabel = 'جارٍ العمل';
    } else if (p.isCheckInOpen) {
      badgeBg = AppColors.primaryLight;
      badgeText = AppColors.primaryDark;
      badgeLabel = 'مفتوحة';
    } else {
      badgeBg = Colors.grey.shade100;
      badgeText = Colors.grey.shade600;
      badgeLabel = 'قادمة';
    }

    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 3),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Row(
            children: [
              Container(
                width: 6,
                height: 6,
                decoration: BoxDecoration(
                  color: badgeText,
                  shape: BoxShape.circle,
                ),
              ),
              const SizedBox(width: 6),
              Text(
                p.name,
                style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: AppColors.textPrimary),
              ),
              const SizedBox(width: 6),
              Text(
                '(${ArabicDateFormatter.formatTimeString(p.startTime)} - ${ArabicDateFormatter.formatTimeString(p.endTime)})',
                style: const TextStyle(fontSize: 11, color: AppColors.textSecondary),
              ),
            ],
          ),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
            decoration: BoxDecoration(
              color: badgeBg,
              borderRadius: BorderRadius.circular(10),
            ),
            child: Text(
              badgeLabel,
              style: TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: badgeText),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildTimeColumn(
    BuildContext context, {
    required String title,
    required String time,
    required IconData icon,
  }) {
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.center,
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(icon, size: 13, color: AppColors.textSecondary),
            const SizedBox(width: 4),
            Flexible(
              child: Text(
                title,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(
                  color: AppColors.textSecondary,
                  fontSize: 11,
                ),
              ),
            ),
          ],
        ),
        const SizedBox(height: 4),
        Text(
          time,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: const TextStyle(
            fontWeight: FontWeight.bold,
            fontSize: 13,
            color: AppColors.textPrimary,
          ),
        ),
      ],
    );
  }
}
