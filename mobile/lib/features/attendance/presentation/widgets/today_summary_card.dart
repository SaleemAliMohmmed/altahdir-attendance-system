import 'package:altahdir_app/core/constants/app_colors.dart';
import 'package:altahdir_app/core/constants/app_strings.dart';
import 'package:altahdir_app/core/utils/arabic_date_formatter.dart';
import 'package:altahdir_app/features/attendance/data/models/today_status_model.dart';
import 'package:flutter/material.dart';

class TodaySummaryCard extends StatelessWidget {
  final TodayStatusModel? todayStatus;

  const TodaySummaryCard({
    super.key,
    required this.todayStatus,
  });

  @override
  Widget build(BuildContext context) {
    final status = todayStatus;
    final checkInTime = ArabicDateFormatter.formatTimeString(status?.checkInTime);
    final checkOutTime = ArabicDateFormatter.formatTimeString(status?.checkOutTime);
    final workingHours = status?.currentWorkingHours ?? 0.0;
    final lateMinutes = status?.lateMinutes ?? 0;

    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: AppColors.card,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: AppColors.divider),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text(
                AppStrings.todaySummaryTitle,
                style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
              ),
              if (status?.statusLabel != null)
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                  decoration: BoxDecoration(
                    color: status?.statusCode == 'late'
                        ? AppColors.warningLight
                        : AppColors.primaryLight,
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Text(
                    status!.statusLabel!,
                    style: TextStyle(
                      color: status.statusCode == 'late'
                          ? AppColors.warning
                          : AppColors.primaryDark,
                      fontWeight: FontWeight.bold,
                      fontSize: 12,
                    ),
                  ),
                ),
            ],
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                child: _buildMetricTile(
                  icon: Icons.login,
                  iconColor: AppColors.primary,
                  label: AppStrings.checkInTimeLabel,
                  value: checkInTime,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: _buildMetricTile(
                  icon: Icons.logout,
                  iconColor: AppColors.warning,
                  label: AppStrings.checkOutTimeLabel,
                  value: checkOutTime,
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: _buildMetricTile(
                  icon: Icons.timelapse,
                  iconColor: AppColors.info,
                  label: AppStrings.workingHoursLabel,
                  value: '$workingHours ساعة',
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: _buildMetricTile(
                  icon: Icons.warning_amber_rounded,
                  iconColor: lateMinutes > 0 ? AppColors.error : AppColors.success,
                  label: AppStrings.lateMinutesLabel,
                  value: '$lateMinutes دقيقة',
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildMetricTile({
    required IconData icon,
    required Color iconColor,
    required String label,
    required String value,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 14),
      decoration: BoxDecoration(
        color: AppColors.background,
        borderRadius: BorderRadius.circular(14),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, size: 16, color: iconColor),
              const SizedBox(width: 6),
              Text(
                label,
                style: const TextStyle(
                  fontSize: 11,
                  color: AppColors.textSecondary,
                ),
              ),
            ],
          ),
          const SizedBox(height: 6),
          Text(
            value,
            style: const TextStyle(
              fontSize: 14,
              fontWeight: FontWeight.bold,
              color: AppColors.textPrimary,
            ),
          ),
        ],
      ),
    );
  }
}
