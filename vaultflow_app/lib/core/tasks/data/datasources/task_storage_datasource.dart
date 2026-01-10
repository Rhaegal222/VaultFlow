import 'package:shared_preferences/shared_preferences.dart';

/// Data source for persisting task-related data locally
class TaskStorageDataSource {
  static const _keyPrefix = 'bg_task_';

  final SharedPreferences _prefs;

  TaskStorageDataSource(this._prefs);

  /// Reload data from disk (useful to sync with background isolate updates)
  Future<void> reload() async {
    await _prefs.reload();
  }

  /// Save task metadata
  Future<void> saveTaskInfo({
    required String taskId,
    required String displayName,
    DateTime? lastRun,
  }) async {
    await _prefs.setString('$_keyPrefix${taskId}_name', displayName);

    if (lastRun != null) {
      await _prefs.setInt(
          '$_keyPrefix${taskId}_last_run', lastRun.millisecondsSinceEpoch);
    }
  }

  /// Get task display name
  String? getTaskName(String taskId) {
    return _prefs.getString('$_keyPrefix${taskId}_name');
  }

  /// Get last run time for a task
  DateTime? getLastRunTime(String taskId) {
    final timestamp = _prefs.getInt('$_keyPrefix${taskId}_last_run');
    if (timestamp == null) return null;

    return DateTime.fromMillisecondsSinceEpoch(timestamp);
  }

  /// Update last run time
  Future<void> updateLastRunTime(String taskId, DateTime dateTime) async {
    await _prefs.setInt(
      '$_keyPrefix${taskId}_last_run',
      dateTime.millisecondsSinceEpoch,
    );
  }

  /// Get execution count for a task
  int getExecutionCount(String taskId) {
    return _prefs.getInt('$_keyPrefix${taskId}_exec_count') ?? 0;
  }

  /// Increment execution count for a task
  Future<void> incrementExecutionCount(String taskId) async {
    final currentCount = getExecutionCount(taskId);
    await _prefs.setInt('$_keyPrefix${taskId}_exec_count', currentCount + 1);
  }

  /// Get last execution status for a task
  String? getLastStatus(String taskId) {
    return _prefs.getString('$_keyPrefix${taskId}_last_status');
  }

  /// Save last execution status for a task
  Future<void> saveLastStatus(String taskId, String status) async {
    await _prefs.setString('$_keyPrefix${taskId}_last_status', status);
  }

  /// Save task frequency (in milliseconds)
  Future<void> saveTaskFrequency(String taskId, int frequencyMs) async {
    await _prefs.setInt('$_keyPrefix${taskId}_frequency', frequencyMs);
  }

  /// Get task frequency (in milliseconds)
  int? getTaskFrequency(String taskId) {
    return _prefs.getInt('$_keyPrefix${taskId}_frequency');
  }

  /// Get list of all registered task IDs
  List<String> getAllTaskIds() {
    final allKeys = _prefs.getKeys();
    final taskIds = <String>{};

    for (final key in allKeys) {
      if (key.startsWith(_keyPrefix) && key.endsWith('_name')) {
        final taskId =
            key.replaceFirst(_keyPrefix, '').replaceFirst('_name', '');
        taskIds.add(taskId);
      }
    }

    return taskIds.toList();
  }

  /// Clear all data for a specific task
  Future<void> clearTaskData(String taskId) async {
    final prefix = '$_keyPrefix$taskId';
    final allKeys = _prefs.getKeys().where((key) => key.startsWith(prefix));

    for (final key in allKeys) {
      await _prefs.remove(key);
    }
  }

  /// Clear all task data
  Future<void> clearAllTaskData() async {
    final allKeys = _prefs.getKeys().where((key) => key.startsWith(_keyPrefix));

    for (final key in allKeys) {
      await _prefs.remove(key);
    }
  }
}
