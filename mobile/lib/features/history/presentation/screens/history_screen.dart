import 'package:altahdir_app/core/constants/app_colors.dart';
import 'package:altahdir_app/core/constants/app_strings.dart';
import 'package:altahdir_app/core/utils/arabic_date_formatter.dart';
import 'package:altahdir_app/features/attendance/data/models/attendance_model.dart';
import 'package:altahdir_app/features/history/presentation/bloc/history_bloc.dart';
import 'package:altahdir_app/features/history/presentation/bloc/history_event.dart';
import 'package:altahdir_app/features/history/presentation/bloc/history_state.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';

class HistoryScreen extends StatefulWidget {
  const HistoryScreen({super.key});

  @override
  State<HistoryScreen> createState() => _HistoryScreenState();
}

class _HistoryScreenState extends State<HistoryScreen> {
  int _selectedMonth = DateTime.now().month;
  final int _selectedYear = DateTime.now().year;

  @override
  void initState() {
    super.initState();
    _fetchHistory();
  }

  void _fetchHistory() {
    context.read<HistoryBloc>().add(
          LoadHistoryEvent(
            month: _selectedMonth,
            year: _selectedYear,
          ),
        );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text(AppStrings.historyTitle),
      ),
      body: Column(
        children: [
          // Month Selector Filter
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
            color: AppColors.surface,
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Row(
                  children: [
                    const Icon(Icons.calendar_month, color: AppColors.primary, size: 20),
                    const SizedBox(width: 8),
                    Text(
                      '${ArabicDateFormatter.getMonthName(_selectedMonth)} $_selectedYear',
                      style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 15),
                    ),
                  ],
                ),
                PopupMenuButton<int>(
                  icon: const Icon(Icons.filter_list, color: AppColors.primary),
                  tooltip: AppStrings.filterByMonth,
                  onSelected: (month) {
                    setState(() => _selectedMonth = month);
                    _fetchHistory();
                  },
                  itemBuilder: (context) {
                    return List.generate(12, (index) {
                      final monthIndex = index + 1;
                      return PopupMenuItem(
                        value: monthIndex,
                        child: Text(
                          ArabicDateFormatter.getMonthName(monthIndex),
                          style: TextStyle(
                            fontWeight: monthIndex == _selectedMonth ? FontWeight.bold : FontWeight.normal,
                            color: monthIndex == _selectedMonth ? AppColors.primary : null,
                          ),
                        ),
                      );
                    });
                  },
                ),
              ],
            ),
          ),
          const Divider(height: 1, color: AppColors.divider),

          // Attendance History List
          Expanded(
            child: BlocBuilder<HistoryBloc, HistoryState>(
              builder: (context, state) {
                if (state is HistoryLoading) {
                  return const Center(
                    child: CircularProgressIndicator(
                      valueColor: AlwaysStoppedAnimation<Color>(AppColors.primary),
                    ),
                  );
                } else if (state is HistoryLoaded) {
                  if (state.attendances.isEmpty) {
                    return Center(
                      child: Column(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Icon(Icons.event_busy, size: 64, color: AppColors.textMuted.withValues(alpha: 0.5)),
                          const SizedBox(height: 16),
                          const Text(
                            AppStrings.noHistoryFound,
                            style: TextStyle(color: AppColors.textSecondary),
                          ),
                        ],
                      ),
                    );
                  }

                  return RefreshIndicator(
                    onRefresh: () async => _fetchHistory(),
                    child: ListView.separated(
                      padding: const EdgeInsets.all(16),
                      itemCount: state.attendances.length,
                      separatorBuilder: (context, index) => const SizedBox(height: 12),
                      itemBuilder: (context, index) {
                        final item = state.attendances[index];
                        return _buildAttendanceCard(item);
                      },
                    ),
                  );
                } else if (state is HistoryFailure) {
                  return Center(
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        const Icon(Icons.error_outline, size: 48, color: AppColors.error),
                        const SizedBox(height: 12),
                        Text(state.message, style: const TextStyle(color: AppColors.error)),
                        const SizedBox(height: 12),
                        ElevatedButton(
                          onPressed: _fetchHistory,
                          child: const Text('إعادة المحاولة'),
                        ),
                      ],
                    ),
                  );
                }
                return const SizedBox.shrink();
              },
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildAttendanceCard(AttendanceModel item) {
    Color statusColor;
    Color statusBgColor;

    switch (item.statusCode) {
      case 'present':
        statusColor = AppColors.success;
        statusBgColor = AppColors.primaryLight;
        break;
      case 'late':
        statusColor = AppColors.warning;
        statusBgColor = AppColors.warningLight;
        break;
      case 'absent':
        statusColor = AppColors.error;
        statusBgColor = AppColors.errorLight;
        break;
      default:
        statusColor = AppColors.info;
        statusBgColor = AppColors.infoLight;
        break;
    }

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.card,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.divider),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                item.date,
                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: statusBgColor,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Text(
                  item.statusLabel,
                  style: TextStyle(
                    color: statusColor,
                    fontSize: 12,
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: _buildTimeItem('الحضور', ArabicDateFormatter.formatTimeString(item.checkInAt)),
              ),
              Expanded(
                child: _buildTimeItem('الانصراف', ArabicDateFormatter.formatTimeString(item.checkOutAt)),
              ),
              Expanded(
                child: _buildTimeItem('ساعات العمل', '${item.totalWorkingHours} س'),
              ),
              if (item.lateMinutes > 0)
                Expanded(
                  child: _buildTimeItem('تأخير', '${item.lateMinutes} د', color: AppColors.error),
                ),
            ],
          ),
          if (item.notes != null && item.notes!.isNotEmpty) ...[
            const SizedBox(height: 8),
            Text(
              'ملاحظة: ${item.notes}',
              style: const TextStyle(fontSize: 11, color: AppColors.textSecondary),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildTimeItem(String label, String value, {Color? color}) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: const TextStyle(fontSize: 10, color: AppColors.textSecondary),
        ),
        const SizedBox(height: 2),
        Text(
          value,
          style: TextStyle(
            fontSize: 12,
            fontWeight: FontWeight.bold,
            color: color ?? AppColors.textPrimary,
          ),
        ),
      ],
    );
  }
}
