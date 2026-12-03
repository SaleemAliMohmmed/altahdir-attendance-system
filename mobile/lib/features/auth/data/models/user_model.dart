import 'package:altahdir_app/features/auth/data/models/employee_model.dart';
import 'package:equatable/equatable.dart';

class UserModel extends Equatable {
  final int id;
  final String name;
  final String email;
  final String roleCode;
  final String roleLabel;
  final String? avatar;
  final bool isActive;
  final EmployeeModel? employee;

  const UserModel({
    required this.id,
    required this.name,
    required this.email,
    required this.roleCode,
    required this.roleLabel,
    this.avatar,
    required this.isActive,
    this.employee,
  });

  factory UserModel.fromJson(Map<String, dynamic> json) {
    return UserModel(
      id: json['id'] ?? 0,
      name: json['name'] ?? '',
      email: json['email'] ?? '',
      roleCode: json['role']?['code'] ?? 'employee',
      roleLabel: json['role']?['label'] ?? 'موظف',
      avatar: json['avatar'],
      isActive: json['is_active'] ?? true,
      employee: json['employee'] != null ? EmployeeModel.fromJson(json['employee']) : null,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'name': name,
      'email': email,
      'role': {
        'code': roleCode,
        'label': roleLabel,
      },
      'avatar': avatar,
      'is_active': isActive,
      'employee': employee?.toJson(),
    };
  }

  @override
  List<Object?> get props => [
        id,
        name,
        email,
        roleCode,
        roleLabel,
        avatar,
        isActive,
        employee,
      ];
}
