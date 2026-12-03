import 'package:altahdir_app/core/constants/app_strings.dart';
import 'package:altahdir_app/core/network/api_client.dart';
import 'package:altahdir_app/core/services/device_info_service.dart';
import 'package:altahdir_app/core/services/storage_service.dart';
import 'package:altahdir_app/features/attendance/data/repositories/attendance_repository.dart';
import 'package:altahdir_app/features/auth/data/repositories/auth_repository.dart';
import 'package:altahdir_app/main.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  testWidgets('AltahdirApp smoke test renders splash screen', (WidgetTester tester) async {
    final storageService = StorageService();
    final deviceInfoService = DeviceInfoService();
    final apiClient = ApiClient(storageService: storageService);

    final authRepository = AuthRepository(
      apiClient: apiClient,
      storageService: storageService,
      deviceInfoService: deviceInfoService,
    );

    final attendanceRepository = AttendanceRepository(
      apiClient: apiClient,
      deviceInfoService: deviceInfoService,
    );

    await tester.pumpWidget(
      AltahdirApp(
        authRepository: authRepository,
        attendanceRepository: attendanceRepository,
      ),
    );

    expect(find.text(AppStrings.appName), findsOneWidget);
  });
}
