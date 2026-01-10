// FILE: lib/features/activities/presentation/cubit/activities_filter/activities_filter_cubit.dart
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activities_filter.dart';
import 'package:vaultflow_app/features/activities/presentation/cubit/activities_filter/activities_filter_state.dart';

class ActivitiesFilterCubit extends Cubit<ActivitiesFilterState> {
  ActivitiesFilterCubit() : super(ActivitiesFilterState.initial());

  void setSearch(String value) {
    final newFilter = state.filter.copyWith(search: value);
    _emitFilter(newFilter);
  }

  void setDateRange({DateTime? from, DateTime? to}) {
    final newFilter = state.filter.copyWith(from: from, to: to);
    _emitFilter(newFilter);
  }

  void setResponsabili(List<int> ids) {
    final newFilter = state.filter.copyWith(responsabiliIds: ids);
    _emitFilter(newFilter);
  }

  void setStati(List<int> ids) {
    final newFilter = state.filter.copyWith(statiIds: ids);
    _emitFilter(newFilter);
  }

  void setSettori(List<int> ids) {
    final newFilter = state.filter.copyWith(settoriIds: ids);
    _emitFilter(newFilter);
  }

  void setAziende(List<int> ids) {
    final newFilter = state.filter.copyWith(aziendeIds: ids);
    _emitFilter(newFilter);
  }

  void setAziendeEsterne(List<int> ids) {
    final newFilter = state.filter.copyWith(aziendeEsterneIds: ids);
    _emitFilter(newFilter);
  }

  void setTipos(List<int> ids) {
    final newFilter = state.filter.copyWith(tipoIds: ids);
    _emitFilter(newFilter);
  }

  void setTipologias(List<int> ids) {
    final newFilter = state.filter.copyWith(tipologiaIds: ids);
    _emitFilter(newFilter);
  }

  void clearFilters() {
    _emitFilter(ActivitiesFilter.empty);
  }

  void _emitFilter(ActivitiesFilter filter) {
    emit(ActivitiesFilterState(
      filter: filter,
      hasActiveFilters: filter.hasActiveFilters,
    ));
  }
}

