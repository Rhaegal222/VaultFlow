class ActivitiesEndpoints {
  static const String base = 'attivita';
  static const String bootstrap = '$base/bootstrap';
  static const String list = '$base/lista-attivita';

  // Dynamic endpoint for specific activity detail
  static String detail(int activityId) => '$base/$activityId';
}
