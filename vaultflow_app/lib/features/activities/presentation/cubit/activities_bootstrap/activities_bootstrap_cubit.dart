// FILE: lib/features/activities/presentation/cubit/activities_bootstrap/activities_bootstrap_cubit.dart
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/activities/domain/usecases/get_activities_bootstrap_usecase.dart';
import 'package:vaultflow_app/features/activities/presentation/cubit/activities_bootstrap/activities_bootstrap_state.dart';

class ActivitiesBootstrapCubit extends Cubit<ActivitiesBootstrapState> {
  final GetActivitiesBootstrapUseCase getBootstrapUseCase;

  ActivitiesBootstrapCubit({required this.getBootstrapUseCase})
      : super(const ActivitiesBootstrapInitial());

  /// Load bootstrap data (filter options)
  Future<void> loadBootstrap() async {
    emit(const ActivitiesBootstrapLoading());

    final result = await getBootstrapUseCase(NoParams());

    result.fold(
      (failure) => emit(ActivitiesBootstrapFailure(failure.message)),
      (bootstrap) => emit(ActivitiesBootstrapLoaded(bootstrap)),
    );
  }
}

