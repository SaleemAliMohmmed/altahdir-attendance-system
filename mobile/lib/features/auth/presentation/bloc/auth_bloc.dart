import 'package:altahdir_app/core/network/api_exceptions.dart';
import 'package:altahdir_app/features/auth/data/repositories/auth_repository.dart';
import 'package:altahdir_app/features/auth/presentation/bloc/auth_event.dart';
import 'package:altahdir_app/features/auth/presentation/bloc/auth_state.dart';
import 'package:flutter_bloc/flutter_bloc.dart';

class AuthBloc extends Bloc<AuthEvent, AuthState> {
  final AuthRepository _authRepository;

  AuthBloc({required AuthRepository authRepository})
      : _authRepository = authRepository,
        super(AuthInitial()) {
    on<CheckAuthSessionEvent>(_onCheckAuthSession);
    on<LoginSubmittedEvent>(_onLoginSubmitted);
    on<BiometricLoginRequestedEvent>(_onBiometricLoginRequested);
    on<LogoutRequestedEvent>(_onLogoutRequested);
  }

  Future<void> _onCheckAuthSession(
    CheckAuthSessionEvent event,
    Emitter<AuthState> emit,
  ) async {
    emit(AuthLoading());
    try {
      final hasToken = await _authRepository.hasSavedToken();
      if (!hasToken) {
        emit(Unauthenticated());
        return;
      }

      final user = await _authRepository.getProfile();
      if (user != null) {
        emit(Authenticated(user: user));
      } else {
        emit(Unauthenticated());
      }
    } catch (_) {
      emit(Unauthenticated());
    }
  }

  Future<void> _onLoginSubmitted(
    LoginSubmittedEvent event,
    Emitter<AuthState> emit,
  ) async {
    emit(AuthLoading());
    try {
      final user = await _authRepository.login(
        login: event.login,
        password: event.password,
      );
      emit(Authenticated(user: user));
    } on ApiException catch (e) {
      emit(AuthFailure(message: e.message, statusCode: e.statusCode));
    } catch (e) {
      emit(AuthFailure(message: e.toString()));
    }
  }

  Future<void> _onBiometricLoginRequested(
    BiometricLoginRequestedEvent event,
    Emitter<AuthState> emit,
  ) async {
    emit(AuthLoading());
    try {
      final user = await _authRepository.biometricLogin();
      emit(Authenticated(user: user));
    } on ApiException catch (e) {
      emit(AuthFailure(message: e.message, statusCode: e.statusCode));
    } catch (e) {
      emit(AuthFailure(message: e.toString()));
    }
  }

  Future<void> _onLogoutRequested(
    LogoutRequestedEvent event,
    Emitter<AuthState> emit,
  ) async {
    emit(AuthLoading());
    await _authRepository.logout();
    emit(Unauthenticated());
  }
}
