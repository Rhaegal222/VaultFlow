import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/dashboard/presentation/cubit/dashboard_state.dart';

class DashboardCubit extends Cubit<DashboardState> {
  DashboardCubit() : super(DashboardInitial());

  Future<void> loadDashboard() async {
    emit(DashboardLoading());
    try {
      // In a real scenario, we might wait for other streams or futures here.
      // For now, we assume the page triggers individual feature loaders
      // and this just represents the "Dashboard" container being ready.
      // If we wanted to orchestrate, we would need dependencies injected.
      // Given the legacy mix, we'll keep it simple for now.
      emit(DashboardLoaded());
    } catch (e) {
      emit(DashboardError(e.toString()));
    }
  }
}

