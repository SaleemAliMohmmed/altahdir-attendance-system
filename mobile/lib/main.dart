import 'package:altahdir_app/core/constants/api_endpoints.dart';
import 'package:altahdir_app/core/constants/app_strings.dart';
import 'package:altahdir_app/core/network/api_client.dart';
import 'package:altahdir_app/core/services/device_info_service.dart';
import 'package:altahdir_app/core/services/storage_service.dart';
import 'package:altahdir_app/core/theme/app_theme.dart';
import 'package:altahdir_app/core/utils/ui_helpers.dart';
import 'package:altahdir_app/features/attendance/data/repositories/attendance_repository.dart';
import 'package:altahdir_app/features/attendance/presentation/bloc/attendance_bloc.dart';
import 'package:altahdir_app/features/auth/data/repositories/auth_repository.dart';
import 'package:altahdir_app/features/auth/presentation/bloc/auth_bloc.dart';
import 'package:altahdir_app/features/auth/presentation/screens/splash_screen.dart';
import 'package:altahdir_app/features/history/presentation/bloc/history_bloc.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:flutter_localizations/flutter_localizations.dart';

void main() async {
  WidgetsFlutterBinding.ensureInitialized();

  // Initialize Core Services
  final storageService = StorageService();
  final savedServerUrl = await storageService.getServerUrl();
  if (savedServerUrl != null && savedServerUrl.isNotEmpty) {
    ApiEndpoints.setCustomBaseUrl(savedServerUrl);
  }
  final deviceInfoService = DeviceInfoService();
  final apiClient = ApiClient(storageService: storageService);

  // Initialize Repositories
  final authRepository = AuthRepository(
    apiClient: apiClient,
    storageService: storageService,
    deviceInfoService: deviceInfoService,
  );

  final attendanceRepository = AttendanceRepository(
    apiClient: apiClient,
    deviceInfoService: deviceInfoService,
  );

  runApp(
    AltahdirApp(
      authRepository: authRepository,
      attendanceRepository: attendanceRepository,
    ),
  );
}

class AltahdirApp extends StatelessWidget {
  final AuthRepository authRepository;
  final AttendanceRepository attendanceRepository;

  const AltahdirApp({
    super.key,
    required this.authRepository,
    required this.attendanceRepository,
  });

  @override
  Widget build(BuildContext context) {
    return MultiBlocProvider(
      providers: [
        BlocProvider<AuthBloc>(
          create: (_) => AuthBloc(authRepository: authRepository),
        ),
        BlocProvider<AttendanceBloc>(
          create: (_) => AttendanceBloc(attendanceRepository: attendanceRepository),
        ),
        BlocProvider<HistoryBloc>(
          create: (_) => HistoryBloc(attendanceRepository: attendanceRepository),
        ),
      ],
      child: MaterialApp(
        scaffoldMessengerKey: UiHelpers.scaffoldMessengerKey,
        title: AppStrings.appName,
        debugShowCheckedModeBanner: false,
        theme: AppTheme.lightTheme,
        locale: const Locale('ar'),
        supportedLocales: const [
          Locale('ar'),
        ],
        localizationsDelegates: const [
          GlobalMaterialLocalizations.delegate,
          GlobalWidgetsLocalizations.delegate,
          GlobalCupertinoLocalizations.delegate,
        ],
        builder: (context, child) {
          return Directionality(
            textDirection: TextDirection.rtl,
            child: child ?? const SizedBox.shrink(),
          );
        },
        home: const SplashScreen(),
      ),
    );
  }
}
