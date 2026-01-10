import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/activities/domain/usecases/get_activity_by_id_usecase.dart';
import 'package:vaultflow_app/features/activities/presentation/cubit/activity_detail/activity_detail_state.dart';

class ActivityDetailCubit extends Cubit<ActivityDetailState> {
  final GetActivityByIdUseCase getActivityByIdUseCase;

  ActivityDetailCubit({required this.getActivityByIdUseCase})
      : super(const ActivityDetailInitial());

  Future<void> loadActivity(int id) async {
    emit(const ActivityDetailLoading());
    final result = await getActivityByIdUseCase(id);
    result.fold(
      (failure) => emit(ActivityDetailFailure(failure.message)),
      (activity) => emit(ActivityDetailLoaded(activity)),
    );
  }
}

