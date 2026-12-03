import 'package:altahdir_app/core/constants/app_colors.dart';
import 'package:altahdir_app/core/constants/app_strings.dart';
import 'package:altahdir_app/core/utils/ui_helpers.dart';
import 'package:altahdir_app/features/attendance/presentation/bloc/attendance_bloc.dart';
import 'package:altahdir_app/features/attendance/presentation/bloc/attendance_event.dart';
import 'package:altahdir_app/features/attendance/presentation/bloc/attendance_state.dart';
import 'package:altahdir_app/features/attendance/presentation/widgets/biometric_action_button.dart';
import 'package:altahdir_app/features/attendance/presentation/widgets/friday_holiday_card.dart';
import 'package:altahdir_app/features/attendance/presentation/widgets/live_clock_widget.dart';
import 'package:altahdir_app/features/attendance/presentation/widgets/profile_bottom_sheet.dart';
import 'package:altahdir_app/features/attendance/presentation/widgets/shift_status_card.dart';
import 'package:altahdir_app/features/attendance/presentation/widgets/today_summary_card.dart';
import 'package:altahdir_app/features/auth/presentation/bloc/auth_bloc.dart';
import 'package:altahdir_app/features/auth/presentation/bloc/auth_state.dart';
import 'package:altahdir_app/features/history/presentation/screens/history_screen.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';

class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  @override
  void initState() {
    super.initState();
    context.read<AttendanceBloc>().add(const LoadTodayStatusEvent());
  }

  @override
  Widget build(BuildContext context) {
    return BlocConsumer<AttendanceBloc, AttendanceState>(
      listener: (context, state) {
        if (state is AttendanceFailure) {
          UiHelpers.showErrorDialog(
            context: context,
            message: state.message,
            title: 'تنبيه نظام التحضير',
          );
        } else if (state is AttendanceActionSuccess) {
          UiHelpers.showSuccessToast(state.message);
        }
      },
      builder: (context, state) {
        final todayStatus = (state is AttendanceLoaded)
            ? state.todayStatus
            : ((state is AttendanceActionInProgress)
                ? state.currentStatus
                : ((state is AttendanceFailure) ? state.currentStatus : null));

        final isLoading = state is AttendanceLoading;
        final isActionInProgress = state is AttendanceActionInProgress;
        final isFriday = todayStatus?.isTodayFriday ?? (DateTime.now().weekday == DateTime.friday);

        return Scaffold(
          appBar: AppBar(
            leading: BlocBuilder<AuthBloc, AuthState>(
              builder: (context, authState) {
                if (authState is Authenticated) {
                  return IconButton(
                    icon: const Icon(Icons.account_circle_outlined, size: 28),
                    onPressed: () {
                      showModalBottomSheet(
                        context: context,
                        isScrollControlled: true,
                        backgroundColor: Colors.transparent,
                        builder: (_) => ProfileBottomSheet(user: authState.user),
                      );
                    },
                  );
                }
                return const SizedBox.shrink();
              },
            ),
            title: const Text(AppStrings.appName),
            actions: [
              IconButton(
                icon: const Icon(Icons.history_rounded),
                tooltip: AppStrings.historyTitle,
                onPressed: () {
                  Navigator.of(context).push(
                    MaterialPageRoute(builder: (_) => const HistoryScreen()),
                  );
                },
              ),
              IconButton(
                icon: const Icon(Icons.refresh_rounded),
                tooltip: 'تحديث',
                onPressed: () {
                  context.read<AttendanceBloc>().add(const LoadTodayStatusEvent());
                },
              ),
            ],
          ),
          body: isLoading && todayStatus == null
              ? const Center(
                  child: CircularProgressIndicator(
                    valueColor: AlwaysStoppedAnimation<Color>(AppColors.primary),
                  ),
                )
              : RefreshIndicator(
                  onRefresh: () async {
                    context.read<AttendanceBloc>().add(const LoadTodayStatusEvent(isSilent: true));
                  },
                  child: SingleChildScrollView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        // User Welcome Header
                        BlocBuilder<AuthBloc, AuthState>(
                          builder: (context, authState) {
                            final userName = authState is Authenticated ? authState.user.name : 'الموظف';
                            return Row(
                              children: [
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        'أهلاً بك، $userName 👋',
                                        style: const TextStyle(
                                          fontSize: 18,
                                          fontWeight: FontWeight.bold,
                                        ),
                                      ),
                                      const SizedBox(height: 2),
                                      Text(
                                        isFriday
                                            ? 'عطلة أسبوعية سعيدة - نظام التحضير متوقف اليوم'
                                            : 'سجل حضورك وانصرافك اليومي بكل سهولة',
                                        style: const TextStyle(
                                          fontSize: 12,
                                          color: AppColors.textSecondary,
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                              ],
                            );
                          },
                        ),
                        const SizedBox(height: 16),

                        // Friday Holiday Special Banner
                        if (isFriday) ...[
                          const FridayHolidayCard(),
                          const SizedBox(height: 16),
                        ],

                        // Live Clock Widget
                        const LiveClockWidget(),
                        const SizedBox(height: 16),

                        // Shift Window Status Card
                        ShiftStatusCard(
                          shift: todayStatus?.shift,
                          periods: todayStatus?.periods ?? [],
                          activePeriod: todayStatus?.activePeriod,
                          hasCheckedIn: todayStatus?.hasCheckedIn ?? false,
                          hasCheckedOut: todayStatus?.hasCheckedOut ?? false,
                          isFriday: isFriday,
                        ),
                        const SizedBox(height: 28),

                        // Main Biometric Action Button
                        BiometricActionButton(
                          todayStatus: todayStatus,
                          isLoading: isActionInProgress,
                          isFriday: isFriday,
                        ),
                        const SizedBox(height: 28),

                        // Today's Attendance Metrics Summary (if attendance exists or on normal days)
                        if (!isFriday || (todayStatus?.hasCheckedIn ?? false)) ...[
                          TodaySummaryCard(todayStatus: todayStatus),
                          const SizedBox(height: 24),
                        ],
                      ],
                    ),
                  ),
                ),
        );
      },
    );
  }
}
