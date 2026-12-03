import 'package:altahdir_app/core/constants/app_colors.dart';
import 'package:altahdir_app/core/constants/app_strings.dart';
import 'package:altahdir_app/core/services/biometric_service.dart';
import 'package:altahdir_app/core/services/storage_service.dart';
import 'package:altahdir_app/core/utils/ui_helpers.dart';
import 'package:altahdir_app/features/auth/data/models/user_model.dart';
import 'package:altahdir_app/features/auth/presentation/bloc/auth_bloc.dart';
import 'package:altahdir_app/features/auth/presentation/bloc/auth_event.dart';
import 'package:altahdir_app/features/auth/presentation/screens/login_screen.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';

class ProfileBottomSheet extends StatefulWidget {
  final UserModel user;

  const ProfileBottomSheet({super.key, required this.user});

  @override
  State<ProfileBottomSheet> createState() => _ProfileBottomSheetState();
}

class _ProfileBottomSheetState extends State<ProfileBottomSheet> {
  final _storageService = StorageService();
  final _biometricService = BiometricService();
  bool _isBiometricEnabled = false;
  bool _isLoadingBiometric = true;

  @override
  void initState() {
    super.initState();
    _loadBiometricStatus();
  }

  Future<void> _loadBiometricStatus() async {
    final enabled = await _storageService.isBiometricEnabled();
    if (mounted) {
      setState(() {
        _isBiometricEnabled = enabled;
        _isLoadingBiometric = false;
      });
    }
  }

  Future<void> _toggleBiometric(bool enable) async {
    if (enable) {
      // Check if credentials are already stored
      final credentials = await _storageService.getBiometricCredentials();

      if (credentials == null) {
        // Prompt password to securely link biometric
        if (!mounted) return;
        final password = await _showPasswordPromptDialog();
        if (password == null || password.isEmpty) {
          return;
        }

        final authenticated = await _biometricService.authenticate(
          localizedReason: 'يرجى تأكيد بصمة الإصبع أو الوجه لربط الحساب',
        );

        if (authenticated) {
          await _storageService.saveBiometricCredentials(
            login: widget.user.email,
            password: password,
          );
          if (mounted) {
            setState(() => _isBiometricEnabled = true);
            UiHelpers.showSuccessToast('تم تفعيل الدخول بالبصمة بنجاح');
          }
        } else {
          if (mounted) {
            UiHelpers.showErrorToast('تعذرت المصادقة بالبصمة');
          }
        }
      } else {
        // Credentials already present, confirm biometric
        final authenticated = await _biometricService.authenticate(
          localizedReason: 'يرجى تأكيد بصمة الإصبع أو الوجه للتفعيل',
        );

        if (authenticated) {
          await _storageService.setBiometricEnabled(true);
          if (mounted) {
            setState(() => _isBiometricEnabled = true);
            UiHelpers.showSuccessToast('تم تفعيل الدخول بالبصمة بنجاح');
          }
        }
      }
    } else {
      await _storageService.setBiometricEnabled(false);
      if (mounted) {
        setState(() => _isBiometricEnabled = false);
        UiHelpers.showSuccessToast('تم إلغاء تفعيل الدخول بالبصمة');
      }
    }
  }

  Future<String?> _showPasswordPromptDialog() async {
    final passwordCtrl = TextEditingController();
    bool obscure = true;

    return showDialog<String>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlgState) => AlertDialog(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
          title: const Row(
            children: [
              Icon(Icons.lock_outline, color: AppColors.primary),
              SizedBox(width: 8),
              Text('تأكيد كلمة المرور', style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
            ],
          ),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'يرجى إدخال كلمة المرور لحفظها بشكل مشفر وآمن للدخول بالبصمة:',
                style: TextStyle(fontSize: 13, color: AppColors.textSecondary),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: passwordCtrl,
                obscureText: obscure,
                textDirection: TextDirection.ltr,
                decoration: InputDecoration(
                  hintText: 'كلمة المرور الحالية',
                  prefixIcon: const Icon(Icons.password),
                  suffixIcon: IconButton(
                    icon: Icon(obscure ? Icons.visibility_off : Icons.visibility),
                    onPressed: () => setDlgState(() => obscure = !obscure),
                  ),
                ),
              ),
            ],
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(ctx).pop(null),
              child: const Text('إلغاء'),
            ),
            ElevatedButton(
              onPressed: () => Navigator.of(ctx).pop(passwordCtrl.text.trim()),
              child: const Text('متابعة'),
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final employee = widget.user.employee;

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 20),
      decoration: const BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      child: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // Drag handle
            Center(
              child: Container(
                width: 40,
                height: 4,
                decoration: BoxDecoration(
                  color: AppColors.divider,
                  borderRadius: BorderRadius.circular(2),
                ),
              ),
            ),
            const SizedBox(height: 20),

            // User Header
            Row(
              children: [
                CircleAvatar(
                  radius: 28,
                  backgroundColor: AppColors.primaryLight,
                  child: Text(
                    widget.user.name.isNotEmpty ? widget.user.name[0] : 'U',
                    style: const TextStyle(
                      fontSize: 22,
                      fontWeight: FontWeight.bold,
                      color: AppColors.primaryDark,
                    ),
                  ),
                ),
                const SizedBox(width: 16),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        widget.user.name,
                        style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        employee?.jobTitle ?? widget.user.roleLabel,
                        style: const TextStyle(color: AppColors.textSecondary, fontSize: 13),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 18),
            const Divider(color: AppColors.divider),
            const SizedBox(height: 10),

            // Profile Details
            _buildInfoRow('البريد الإلكتروني', widget.user.email),
            if (employee?.employeeCode != null)
              _buildInfoRow(AppStrings.employeeCode, employee!.employeeCode),
            if (employee?.nationalId != null)
              _buildInfoRow(AppStrings.nationalId, employee!.nationalId!),
            if (employee?.department != null)
              _buildInfoRow(AppStrings.department, employee!.department!),
            if (employee?.shift?.name != null)
              _buildInfoRow(AppStrings.shiftName, employee!.shift!.name),
            if (employee?.deviceModel != null)
              _buildInfoRow(AppStrings.deviceModel, employee!.deviceModel!),

            const SizedBox(height: 16),
            const Divider(color: AppColors.divider),
            const SizedBox(height: 10),

            // Biometric Login Setting Card
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
              decoration: BoxDecoration(
                color: AppColors.background,
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: AppColors.divider),
              ),
              child: Row(
                children: [
                  Container(
                    padding: const EdgeInsets.all(8),
                    decoration: BoxDecoration(
                      color: AppColors.primaryLight,
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: const Icon(Icons.fingerprint_rounded, color: AppColors.primary, size: 24),
                  ),
                  const SizedBox(width: 12),
                  const Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'تسجيل الدخول بالبصمة',
                          style: TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
                        ),
                        SizedBox(height: 2),
                        Text(
                          'الدخول السريع ببصمة الإصبع أو الوجه',
                          style: TextStyle(color: AppColors.textSecondary, fontSize: 11),
                        ),
                      ],
                    ),
                  ),
                  _isLoadingBiometric
                      ? const SizedBox(
                          width: 24,
                          height: 24,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : Switch(
                          value: _isBiometricEnabled,
                          activeTrackColor: AppColors.primary,
                          onChanged: _toggleBiometric,
                        ),
                ],
              ),
            ),
            const SizedBox(height: 20),

            // Logout Button
            OutlinedButton.icon(
              style: OutlinedButton.styleFrom(
                foregroundColor: AppColors.error,
                side: const BorderSide(color: AppColors.error),
                padding: const EdgeInsets.symmetric(vertical: 12),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
              ),
              icon: const Icon(Icons.logout, size: 20),
              label: const Text(AppStrings.logoutButton, style: TextStyle(fontWeight: FontWeight.bold)),
              onPressed: () async {
                final confirmed = await UiHelpers.showConfirmDialog(
                  context: context,
                  title: AppStrings.logoutConfirmTitle,
                  message: AppStrings.logoutConfirmMessage,
                  confirmText: AppStrings.confirm,
                  confirmColor: AppColors.error,
                );

                if (confirmed == true && context.mounted) {
                  Navigator.pop(context); // Close modal
                  context.read<AuthBloc>().add(LogoutRequestedEvent());
                  Navigator.of(context).pushAndRemoveUntil(
                    MaterialPageRoute(builder: (_) => const LoginScreen()),
                    (route) => false,
                  );
                }
              },
            ),
            const SizedBox(height: 12),
          ],
        ),
      ),
    );
  }

  Widget _buildInfoRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(
            label,
            style: const TextStyle(color: AppColors.textSecondary, fontSize: 13),
          ),
          Text(
            value,
            style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13),
          ),
        ],
      ),
    );
  }
}
