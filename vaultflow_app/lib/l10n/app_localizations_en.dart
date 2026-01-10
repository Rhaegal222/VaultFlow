// ignore: unused_import
import 'package:intl/intl.dart' as intl;
import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for English (`en`).
class AppLocalizationsEn extends AppLocalizations {
  AppLocalizationsEn([String locale = 'en']) : super(locale);

  @override
  String get allow => 'Allow use';

  @override
  String get auth_backToLogin => 'Back to Login';

  @override
  String get auth_emailLabel => 'Email';

  @override
  String get auth_emailPlaceholder => 'Enter email';

  @override
  String get auth_forgotPassword_backButton => 'Go Back';

  @override
  String get auth_forgotPassword_newPasswordLabel => 'New Password';

  @override
  String get auth_forgotPassword_newPasswordSubtitle =>
      'Enter your new password.';

  @override
  String get auth_forgotPassword_newPasswordTitle => 'New Password';

  @override
  String get auth_forgotPassword_pageTitle => 'Recover Password';

  @override
  String get auth_forgotPassword_recoverSubtitle =>
      'Enter your email to receive the reset code.';

  @override
  String get auth_forgotPassword_recoverTitle => 'Recover Password';

  @override
  String get auth_forgotPassword_resendButton => 'Resend';

  @override
  String auth_forgotPassword_resendTimer(int seconds) {
    return 'Resend ($seconds s)';
  }

  @override
  String get auth_forgotPassword_resetButton => 'Reset Password';

  @override
  String get auth_forgotPassword_sendCodeButton => 'Send Code';

  @override
  String get auth_forgotPassword_successMessage =>
      'Password reset successfully';

  @override
  String get auth_forgotPassword_successSubtitle =>
      'Your password has been successfully updated. You can now log in.';

  @override
  String get auth_forgotPassword_successTitle => 'Password Reset!';

  @override
  String get auth_forgotPassword_verifyButton => 'Verify Code';

  @override
  String get auth_forgotPassword_verifyCodeLabel => 'Verification Code';

  @override
  String get auth_forgotPassword_verifyCodeSubtitle =>
      'Enter the code sent to your email.';

  @override
  String get auth_forgotPassword_verifyCodeTitle => 'Verify Code';

  @override
  String get auth_loginTitle => 'Login';

  @override
  String get auth_password => 'Password';

  @override
  String get auth_twoFactor_codeLabel => '2FA Code';

  @override
  String get auth_twoFactor_errorMissingToken => 'Error: Missing 2FA Token';

  @override
  String get auth_twoFactor_resendButton => 'Resend';

  @override
  String auth_twoFactor_resendTimer(int seconds) {
    return 'Resend ($seconds s)';
  }

  @override
  String get auth_twoFactor_subtitle =>
      'Enter the 6-digit code sent to your email';

  @override
  String get auth_twoFactor_title => 'Two-Factor Authentication';

  @override
  String get auth_twoFactor_verifyButton => 'Verify';

  @override
  String get auth_username => 'Username';

  @override
  String get common_accessDenied => 'Access Denied';

  @override
  String get common_accessDeniedMessage =>
      'You do not have the necessary permissions to view this page.';

  @override
  String get common_back => 'Back';

  @override
  String get common_cancel => 'Cancel';

  @override
  String get common_close => 'Close';

  @override
  String get common_confirm => 'Confirm';

  @override
  String get common_error => 'Error';

  @override
  String get common_home => 'Home';

  @override
  String get common_insufficientPermissions => 'Insufficient Permissions';

  @override
  String get common_loading => 'Loading...';

  @override
  String get common_ok => 'OK';

  @override
  String get common_password => 'Password';

  @override
  String get common_preparing => 'Preparing...';

  @override
  String get common_profile => 'Profile';

  @override
  String get common_update_available_message =>
      'A new version of the application is available. Please update to get the latest features and fixes.';

  @override
  String get common_update_available_title => 'Update Available';

  @override
  String get common_update_later => 'Later';

  @override
  String get common_update_now => 'Update Now';

  @override
  String common_version(String version) {
    return 'Version $version';
  }

  @override
  String get core_unexpected_error =>
      'An unexpected error occurred. Please try again later or contact support.';

  @override
  String get dashboard_afternoon => 'Afternoon';

  @override
  String get dashboard_comingSoon => 'Feature coming soon...';

  @override
  String get dashboard_defaultUser => 'User';

  @override
  String dashboard_earlyExitMessage(String now, String scheduled) {
    return 'You are leaving at $now before $scheduled. Confirm?';
  }

  @override
  String get dashboard_earlyExitTitle => 'Early exit';

  @override
  String get dashboard_enterReasonHint => 'Enter the reason';

  @override
  String get dashboard_enterReasonMessage =>
      'Enter the reason for the justification';

  @override
  String get dashboard_greeting => 'Welcome back,';

  @override
  String get dashboard_greeting_afternoon => 'Good afternoon,';

  @override
  String get dashboard_greeting_evening => 'Good evening,';

  @override
  String get dashboard_greeting_morning => 'Good morning,';

  @override
  String dashboard_hours(int hours) {
    return '${hours}h';
  }

  @override
  String dashboard_hoursMinutes(int hours, int minutes) {
    return '${hours}h ${minutes}m';
  }

  @override
  String get dashboard_justificationRequiredMessage =>
      'The system requires a justification for the exit (e.g., Overtime).';

  @override
  String get dashboard_justificationRequiredTitle => 'Justification required';

  @override
  String get dashboard_justificationSaved => 'Justification saved';

  @override
  String get dashboard_justifyDelayTitle => 'Justify Delay';

  @override
  String get dashboard_justifyExitTitle => 'Justify Exit';

  @override
  String get dashboard_menuDesktopAccess => 'Desktop Access';

  @override
  String get dashboard_menuDesktopAccessSub => 'Scan QR Code to access';

  @override
  String get dashboard_menuUpdateApp => 'Update App';

  @override
  String get dashboard_menuUpdateAppSub => 'Update app to the latest version';

  @override
  String get dashboard_morning => 'Morning';

  @override
  String get dashboard_noSchedule => 'Configuration not available';

  @override
  String get dashboard_reasonRequired => 'The reason is required';

  @override
  String get dashboard_reasonTooShort => 'Reason too short (min 3 characters)';

  @override
  String dashboard_scheduleSummaryMultiple(int count) {
    return '$count time slots';
  }

  @override
  String dashboard_scheduleSummaryOne(
      String start, String end, String duration) {
    return '$start - $end • $duration';
  }

  @override
  String dashboard_scheduleSummaryTwo(String morningStart, String morningEnd,
      String afternoonStart, String afternoonEnd) {
    return 'Schedule: $morningStart-$morningEnd and $afternoonStart-$afternoonEnd';
  }

  @override
  String get dashboard_scheduleTitle => 'Work Schedule';

  @override
  String dashboard_shift(int number) {
    return 'Shift $number';
  }

  @override
  String get dashboard_shifts => 'Shifts';

  @override
  String get dashboard_timeSlots => 'Time slots';

  @override
  String get dashboard_title => 'Dashboard';

  @override
  String get dashboard_totalHours => 'Total hours';

  @override
  String get dashboard_user_placeholder => 'Guest';

  @override
  String get debug_access_cancel => 'Cancel';

  @override
  String get debug_access_denied => 'Access Denied ❌';

  @override
  String get debug_access_success => 'Debug Mode Unlocked 🔓';

  @override
  String get debug_access_title => 'Debug Access';

  @override
  String get debug_access_unlock => 'Unlock';

  @override
  String get debug_activeWorkers => 'ACTIVE';

  @override
  String get debug_addressUnavailable => 'Address unavailable';

  @override
  String get debug_cancelAction => 'Cancel';

  @override
  String get debug_cancelWorkerAction => 'cancellation';

  @override
  String get debug_cancelWorkerTitle => 'Cancel Worker';

  @override
  String get debug_clearLogs => 'Clear Logs';

  @override
  String get debug_clearLogsConfirmation =>
      'Are you sure you want to clear all logs?';

  @override
  String get debug_clearLogsTooltip => 'Clear Logs';

  @override
  String debug_confirmWorkerAction(Object action) {
    return 'Do you confirm the $action of the worker?\n\n';
  }

  @override
  String get debug_copyLogs => 'Copy Logs';

  @override
  String get debug_copyToClipboard => 'Copy';

  @override
  String get debug_currentPosition => 'Current Position';

  @override
  String get debug_database_noData => 'No data';

  @override
  String debug_database_noDataMessage(String tableName) {
    return 'Table \"$tableName\" contains no data';
  }

  @override
  String get debug_database_openFilters => 'Open Filters';

  @override
  String get debug_database_records => 'Records';

  @override
  String debug_database_recordsCount(int count) {
    return '$count loaded';
  }

  @override
  String get debug_database_selectTable => 'Select a table';

  @override
  String get debug_database_selectTableMessage =>
      'Open filters to select a table to view';

  @override
  String get debug_database_title => 'Database Inspector';

  @override
  String get debug_dateToday => 'Today';

  @override
  String get debug_dateYesterday => 'Yesterday';

  @override
  String get debug_datetime_labelBirthDate => 'Birth Date';

  @override
  String get debug_datetime_labelDate => 'Date';

  @override
  String get debug_datetime_labelDeadline => 'Deadline Date';

  @override
  String get debug_datetime_labelStartTime => 'Start Time';

  @override
  String get debug_datetime_labelTime => 'Time';

  @override
  String get debug_datetime_sectionCombinations => 'COMBINATIONS';

  @override
  String get debug_datetime_sectionDate => 'DATE SELECTION';

  @override
  String get debug_datetime_sectionTime => 'TIME SELECTION';

  @override
  String get debug_datetime_subtitleSelectDate => 'Select a date';

  @override
  String get debug_datetime_subtitleSelectTime => 'Select time';

  @override
  String get debug_datetime_subtitleWithin30Days => 'Within 30 days';

  @override
  String get debug_datetime_title => 'Date & Time';

  @override
  String get debug_deleteAllWorkers => 'Delete All Workers';

  @override
  String get debug_display_actionDelete => 'Delete';

  @override
  String get debug_display_actionExport => 'Export';

  @override
  String get debug_display_actionFilledDesc => 'Filled variant';

  @override
  String get debug_display_actionFilledLabel => 'Action Chips Filled';

  @override
  String get debug_display_actionFilter => 'Filter';

  @override
  String get debug_display_actionOutlineDesc => 'For toolbar actions';

  @override
  String get debug_display_actionOutlineLabel => 'Action Chips Outline';

  @override
  String get debug_display_actionSave => 'Save';

  @override
  String get debug_display_actionShare => 'Share';

  @override
  String get debug_display_actionSort => 'Sort';

  @override
  String get debug_display_avatarOverflow => 'Group with overflow';

  @override
  String get debug_display_avatarOverflowDesc => '6 members, show 4 + counter';

  @override
  String get debug_display_avatarSizes => 'Different sizes';

  @override
  String get debug_display_avatarSizesDesc => 'Small, medium and large avatars';

  @override
  String get debug_display_avatarSmall => 'Small group';

  @override
  String get debug_display_avatarSmallDesc => 'Three team members';

  @override
  String get debug_display_badgeDot => 'Badge with Dot';

  @override
  String get debug_display_badgeDotDesc => 'Variant with colored dot';

  @override
  String get debug_display_badgeFilled => 'Filled Badge';

  @override
  String get debug_display_badgeFilledDesc =>
      'Colored background with contrasted text';

  @override
  String get debug_display_badgeOutline => 'Outline Badge';

  @override
  String get debug_display_badgeOutlineDesc => 'Colored border with text';

  @override
  String get debug_display_chipDisabledDesc => 'isEnabled: false';

  @override
  String get debug_display_chipDisabledLabel => 'Disabled chip';

  @override
  String get debug_display_chipFilterDesc => 'New component with FilterOption';

  @override
  String get debug_display_chipFilterLabel =>
      'Filter Chips with horizontal scroll';

  @override
  String get debug_display_chipNoIconDesc => 'Text only, horizontal scroll';

  @override
  String get debug_display_chipNoIconLabel => 'Chips without icons';

  @override
  String get debug_display_emptyFolderMessage =>
      'There are no files in this folder';

  @override
  String get debug_display_emptyFolderTitle => 'Empty folder';

  @override
  String get debug_display_emptySearchMessage =>
      'Try modifying the search filters';

  @override
  String get debug_display_emptySearchTitle => 'No results';

  @override
  String get debug_display_emptyTaskAction => 'Create Task';

  @override
  String get debug_display_emptyTaskMessage =>
      'Create your first task to start organizing your work';

  @override
  String get debug_display_emptyTaskTitle => 'No tasks available';

  @override
  String get debug_display_filterActive => 'Active';

  @override
  String get debug_display_filterAllTasks => 'All Tasks';

  @override
  String get debug_display_filterArchived => 'Archived';

  @override
  String get debug_display_filterMonth => 'This Month';

  @override
  String get debug_display_filterTasks => 'Filter tasks';

  @override
  String get debug_display_filterToday => 'Today';

  @override
  String get debug_display_filterWeek => 'This Week';

  @override
  String get debug_display_projectAdd => 'Add';

  @override
  String get debug_display_projectAllTask => 'All Task';

  @override
  String get debug_display_projectName => 'Pizza & Pints App';

  @override
  String get debug_display_projectOngoing => 'On-going';

  @override
  String get debug_display_projectProgress => 'Progress';

  @override
  String get debug_display_projectTasks => '14 of 22 tasks';

  @override
  String get debug_display_sectionActionChips => 'ACTION CHIPS';

  @override
  String get debug_display_sectionAvatars => 'AVATAR GROUPS';

  @override
  String get debug_display_sectionBadges => 'STATUS BADGES';

  @override
  String get debug_display_sectionCombined => 'COMBINED EXAMPLES';

  @override
  String get debug_display_sectionEmpty => 'EMPTY STATES';

  @override
  String get debug_display_sectionFilterChips => 'FILTER CHIPS';

  @override
  String get debug_display_sectionTimeline => 'TIMELINE SECTIONS';

  @override
  String get debug_display_statusCompleted => 'Completed';

  @override
  String get debug_display_statusHigh => 'High';

  @override
  String get debug_display_statusInProgress => 'In Progress';

  @override
  String get debug_display_statusInWork => 'in work';

  @override
  String get debug_display_statusLow => 'Low';

  @override
  String get debug_display_statusMedium => 'Medium';

  @override
  String get debug_display_statusTodo => 'To Do';

  @override
  String get debug_display_teamDesign => 'Design Team';

  @override
  String get debug_display_teamDevelopment => 'Development Team (6 members)';

  @override
  String get debug_display_timelineMeeting => 'Client Meeting';

  @override
  String get debug_display_timelineReview => 'Design Review';

  @override
  String get debug_display_timelineStandup => 'Team Standup';

  @override
  String get debug_display_title => 'Display & Tags';

  @override
  String debug_errorPrefix(Object message) {
    return 'Error: $message';
  }

  @override
  String debug_everyHours(int hours) {
    String _temp0 = intl.Intl.pluralLogic(
      hours,
      locale: localeName,
      other: 'hours',
      one: 'hour',
    );
    return 'Every $hours $_temp0';
  }

  @override
  String debug_everyMinutes(int minutes) {
    return 'Every $minutes minutes';
  }

  @override
  String get debug_filter_fromDateLabel => 'From';

  @override
  String debug_filter_limitLabel(Object count) {
    return 'Limit: $count';
  }

  @override
  String get debug_filter_logLevelLabel => 'Log Level';

  @override
  String get debug_filter_searchLabel => 'Search';

  @override
  String get debug_filter_searchPlaceholder => 'Search logs...';

  @override
  String debug_filter_selectedCount(Object count) {
    return '$count selected';
  }

  @override
  String get debug_filter_sortNewest => 'Newest';

  @override
  String get debug_filter_sortOldest => 'Oldest';

  @override
  String get debug_filter_toDateLabel => 'To';

  @override
  String get debug_forceRunAction => 'forced execution';

  @override
  String get debug_forceRunTitle => 'Force Run';

  @override
  String debug_foreground_daysAgo(int days) {
    return '${days}d ago';
  }

  @override
  String get debug_foreground_forceGps => 'Force GPS';

  @override
  String get debug_foreground_gpsInterval => 'GPS Interval';

  @override
  String get debug_foreground_gpsSent => 'Positions Sent';

  @override
  String debug_foreground_hoursAgo(int hours) {
    return '${hours}h ago';
  }

  @override
  String debug_foreground_intervalHours(int hours) {
    return 'Every $hours hour';
  }

  @override
  String debug_foreground_intervalMinutes(int minutes) {
    return 'Every $minutes min';
  }

  @override
  String get debug_foreground_lastGps => 'Last GPS';

  @override
  String get debug_foreground_lastStatus => 'Last Status';

  @override
  String debug_foreground_minutesAgo(int minutes) {
    return '${minutes}m ago';
  }

  @override
  String get debug_foreground_never => 'Never';

  @override
  String debug_foreground_secondsAgo(int seconds) {
    return '${seconds}s ago';
  }

  @override
  String get debug_foreground_sendingGps => 'Sending GPS...';

  @override
  String get debug_foreground_startService => 'Start Service';

  @override
  String get debug_foreground_statusRunning => 'RUNNING';

  @override
  String get debug_foreground_statusStopped => 'STOPPED';

  @override
  String get debug_foreground_stopService => 'Stop Service';

  @override
  String get debug_foreground_subtitle => 'GPS Tracking in Background';

  @override
  String get debug_foreground_title => 'Foreground Service';

  @override
  String get debug_httpLog_body => 'Body';

  @override
  String get debug_httpLog_errorCode => 'Error Code';

  @override
  String get debug_httpLog_headers => 'Headers';

  @override
  String get debug_httpLog_method => 'Method';

  @override
  String get debug_httpLog_request => 'Request';

  @override
  String get debug_httpLog_response => 'Response';

  @override
  String get debug_httpLog_serverMessage => 'Server Message';

  @override
  String get debug_httpLog_statusCode => 'Status Code';

  @override
  String get debug_inactiveWorkers => 'UNSCHEDULED';

  @override
  String debug_inactiveWorkersSubtitle(int count) {
    return '$count inactive workers';
  }

  @override
  String get debug_inputs_initialText => 'Initial text';

  @override
  String get debug_inputs_labelAttachments => 'Attachments';

  @override
  String get debug_inputs_labelDisabled => 'Disabled Field';

  @override
  String get debug_inputs_labelPassword => 'Password';

  @override
  String get debug_inputs_labelTextarea => 'Textarea';

  @override
  String get debug_inputs_labelUsername => 'Username';

  @override
  String get debug_inputs_notEditable => 'Not editable';

  @override
  String get debug_inputs_placeholderTextarea => 'Write your notes here...';

  @override
  String get debug_inputs_placeholderUsername => 'e.g., John Doe';

  @override
  String get debug_inputs_sectionAttachments => 'ATTACHMENTS';

  @override
  String get debug_inputs_sectionBase => 'BASE FIELDS';

  @override
  String get debug_inputs_sectionTextarea => 'TEXTAREA';

  @override
  String get debug_inputs_textareaExample =>
      'This is a textarea example.\\nYou can freely add line breaks.';

  @override
  String get debug_inputs_title => 'Input & File';

  @override
  String get debug_irreversibleAction => 'This action cannot be undone.';

  @override
  String get debug_layout_buttonCancel => 'Cancel';

  @override
  String get debug_layout_buttonDelete => 'Delete Account';

  @override
  String get debug_layout_buttonDisabled => 'Disabled Action';

  @override
  String get debug_layout_buttonHelp => 'Need help?';

  @override
  String get debug_layout_buttonSave => 'Save Changes';

  @override
  String get debug_layout_canvasLeft => 'Canvas Left';

  @override
  String get debug_layout_canvasRight => 'Canvas Right';

  @override
  String get debug_layout_customAdvanced => 'Show Advanced Details';

  @override
  String get debug_layout_customAdvancedContent =>
      'These are the advanced details that were hidden. You can insert any widget here.';

  @override
  String get debug_layout_customFile => 'Attachments Section';

  @override
  String get debug_layout_customFileLabel => 'Attach file';

  @override
  String get debug_layout_customLabel => 'Details with Label';

  @override
  String get debug_layout_customLabelContent =>
      'Example content with \\\"Pillow\\\" label.';

  @override
  String get debug_layout_customTextarea => 'Show Textarea';

  @override
  String get debug_layout_customTextareaLabel => 'Nested textarea';

  @override
  String get debug_layout_navSettings => 'Profile Settings';

  @override
  String get debug_layout_navSettingsSub => 'Edit your personal information';

  @override
  String get debug_layout_offcanvasContent =>
      'This is example content centered vertically and horizontally.';

  @override
  String get debug_layout_offcanvasTitle => 'Offcanvas Panel';

  @override
  String get debug_layout_pillowLabel => 'Pillow';

  @override
  String get debug_layout_pillowOptional => 'Optional';

  @override
  String get debug_layout_sectionBase => 'BASE LAYOUT';

  @override
  String get debug_layout_sectionButtons => 'BUTTONS';

  @override
  String get debug_layout_sectionCustom => 'CUSTOM CONTROLS';

  @override
  String get debug_layout_swipeApprove => 'Approve';

  @override
  String get debug_layout_swipeLabel => 'Swipe element';

  @override
  String get debug_layout_swipeReject => 'Reject';

  @override
  String get debug_layout_swipeSubtitle =>
      'Drag left/right, long-press to select';

  @override
  String get debug_layout_title => 'Layout & Actions';

  @override
  String get debug_loaders_backgroundSync => 'Background synchronization...';

  @override
  String get debug_loaders_completed => 'completed';

  @override
  String get debug_loaders_labelAnimated => 'Animated loading';

  @override
  String get debug_loaders_labelDataUpdate => 'Data update';

  @override
  String get debug_loaders_labelDownload => 'Download in progress';

  @override
  String get debug_loaders_labelLoading => 'Loading';

  @override
  String get debug_loaders_labelProcessing => 'Processing';

  @override
  String get debug_loaders_labelQuickLoading => 'Quick loading';

  @override
  String get debug_loaders_labelSaving => 'Saving in progress...';

  @override
  String get debug_loaders_labelSync => 'Synchronization';

  @override
  String get debug_loaders_labelUpload => 'File upload';

  @override
  String get debug_loaders_sectionCircular => 'CIRCULAR PROGRESS';

  @override
  String get debug_loaders_sectionCustom => 'CUSTOM LOADERS';

  @override
  String get debug_loaders_sectionInline => 'INLINE LOADERS';

  @override
  String get debug_loaders_sectionLinear => 'LINEAR PROGRESS';

  @override
  String get debug_loaders_title => 'Loaders & Progress';

  @override
  String debug_location_error(String message) {
    return 'Error: $message';
  }

  @override
  String get debug_location_retry => 'Retry';

  @override
  String get debug_location_title => 'Location Status';

  @override
  String get debug_logDetails_data => 'Data';

  @override
  String get debug_logDetails_error => 'Error';

  @override
  String get debug_logDetails_stackTrace => 'Stack Trace';

  @override
  String get debug_logsCopied => 'Logs copied to clipboard';

  @override
  String debug_logs_count_summary(int displayed, int total) {
    return '$displayed displayed / $total total logs';
  }

  @override
  String get debug_logs_filter => 'Filter';

  @override
  String debug_logs_listSummary(Object displayed, Object total) {
    return '$displayed shown / $total total';
  }

  @override
  String get debug_logs_title => 'System Logs';

  @override
  String get debug_mapTitle => 'Visual Map';

  @override
  String get debug_menuTooltip => 'Menu';

  @override
  String get debug_menu_databaseStatus => 'Database Status';

  @override
  String get debug_menu_databaseSubtitle =>
      'Inspect pending and synchronized data';

  @override
  String get debug_menu_datetimeLabel => 'Date & Time';

  @override
  String get debug_menu_datetimeSubtitle => 'Date and time pickers';

  @override
  String get debug_menu_displayLabel => 'Display Components';

  @override
  String get debug_menu_displaySubtitle => 'Badges, avatars and empty states';

  @override
  String get debug_menu_inputsLabel => 'Input & File';

  @override
  String get debug_menu_inputsSubtitle =>
      'Text fields, password and attachments';

  @override
  String get debug_menu_layoutLabel => 'Layout & Actions';

  @override
  String get debug_menu_layoutSubtitle =>
      'Buttons, cards, navigation and swipe';

  @override
  String get debug_menu_loadersLabel => 'Loading';

  @override
  String get debug_menu_loadersSubtitle => 'Status and progress indicators';

  @override
  String get debug_menu_locationStatus => 'Location Status';

  @override
  String get debug_menu_locationSubtitle => 'View coordinates and GPS accuracy';

  @override
  String get debug_menu_logViewer => 'Log Viewer';

  @override
  String get debug_menu_logViewerSubtitle => 'Show app debug logs';

  @override
  String get debug_menu_notifications => 'Debug Notifications';

  @override
  String get debug_menu_notificationsSubtitle =>
      'Test immediate and scheduled notifications';

  @override
  String get debug_menu_selectionLabel => 'Selection';

  @override
  String get debug_menu_selectionSubtitle => 'Toggles, switches and dropdowns';

  @override
  String get debug_menu_systemBridge => 'Debug System';

  @override
  String get debug_menu_systemBridgeSubtitle =>
      'Integration bridge status with system';

  @override
  String get debug_menu_timeTravel => 'Time Travel';

  @override
  String get debug_menu_timeTravelSubtitle => 'Mock device date and time';

  @override
  String get debug_menu_title => 'UI Catalog';

  @override
  String get debug_menu_uiCatalog => 'UI Catalog';

  @override
  String get debug_menu_uiCatalogSubtitle => 'Explore user interface controls';

  @override
  String get debug_menu_workerStatus => 'Worker Status';

  @override
  String get debug_menu_workerSubtitle => 'Show background workers status';

  @override
  String get debug_notification_body => 'This is a test notification';

  @override
  String get debug_notification_cancelAllTooltip => 'Cancel All';

  @override
  String get debug_notification_customScheduleSection => 'Custom Schedule';

  @override
  String get debug_notification_custom_button => 'Schedule Custom';

  @override
  String get debug_notification_date => 'Date';

  @override
  String get debug_notification_diagnosticsSection => 'Diagnostics';

  @override
  String get debug_notification_empty => 'No pending notifications';

  @override
  String get debug_notification_force => 'Force';

  @override
  String get debug_notification_immediateSection =>
      'Immediate Notifications Test';

  @override
  String get debug_notification_immediateWithActions =>
      'Immediate with Actions';

  @override
  String get debug_notification_no_pending => 'No pending notifications.';

  @override
  String get debug_notification_pastDateError =>
      'The selected date/time is in the past';

  @override
  String get debug_notification_past_date_error =>
      'Selected date is in the past.';

  @override
  String debug_notification_pendingTitle(int count) {
    return 'Pending Notifications ($count)';
  }

  @override
  String get debug_notification_pendingTooltip => 'Pending Notifications';

  @override
  String get debug_notification_pending_title => 'Pending Notifications';

  @override
  String get debug_notification_requestExactAlarm =>
      'Request Exact Alarm Permission';

  @override
  String get debug_notification_schedule1Min => 'Schedule in 1 Minute';

  @override
  String get debug_notification_schedule5Min => 'Schedule in 5 Minutes';

  @override
  String get debug_notification_scheduleCustom => 'Schedule Custom';

  @override
  String get debug_notification_schedule_1m => 'In 1 minute';

  @override
  String get debug_notification_schedule_5s => 'In 5 seconds';

  @override
  String get debug_notification_scheduledSection =>
      'Scheduled Notifications Test';

  @override
  String get debug_notification_shiftSection => 'Shift Reminders Test';

  @override
  String get debug_notification_shiftTest =>
      'Test Shift Reminder (Tomorrow 9:00)';

  @override
  String get debug_notification_showNow => 'Show Notification Now';

  @override
  String get debug_notification_time => 'Time';

  @override
  String get debug_notification_timezoneDetection => 'Timezone Detection';

  @override
  String get debug_notification_title => 'Debug Notifications';

  @override
  String get debug_notification_withActions => 'With Actions';

  @override
  String get debug_positionUnavailable =>
      'Position not yet available to display map.';

  @override
  String get debug_refreshAll => 'Refresh All';

  @override
  String get debug_refreshTooltip => 'Refresh';

  @override
  String get debug_runAction => 'Run';

  @override
  String debug_scheduledWorkersSubtitle(int count) {
    return '$count scheduled workers';
  }

  @override
  String get debug_selection_headerCategories => 'Available categories';

  @override
  String get debug_selection_hintCategory => 'Select a category';

  @override
  String get debug_selection_labelCategory => 'Category';

  @override
  String get debug_selection_labelNotifications => 'Push Notifications';

  @override
  String get debug_selection_option1 => 'Option 1';

  @override
  String get debug_selection_option2 => 'Option 2';

  @override
  String get debug_selection_option3 => 'Option 3';

  @override
  String get debug_selection_sheetReset => 'Reset';

  @override
  String get debug_selection_sheetTitle => 'Select category';

  @override
  String get debug_selection_subtitleNotifications =>
      'Receive important updates';

  @override
  String get debug_selection_title => 'Selection';

  @override
  String get debug_system_settings_app => 'App Settings';

  @override
  String get debug_system_settings_appSubtitle => 'Open app settings';

  @override
  String get debug_system_settings_appSubtitleIos =>
      'Open app settings (iOS fallback)';

  @override
  String get debug_system_settings_appSubtitleSystem =>
      'Open system application settings';

  @override
  String get debug_system_settings_datetime => 'Date/Time';

  @override
  String get debug_system_settings_datetimeSubtitle =>
      'Open date and time settings';

  @override
  String get debug_system_settings_location => 'Location';

  @override
  String get debug_system_settings_locationSubtitle =>
      'Open system GPS settings';

  @override
  String get debug_system_settings_network => 'Network';

  @override
  String get debug_system_settings_networkSubtitle =>
      'Open Wi-Fi/Network settings';

  @override
  String get debug_system_title => 'Debug System';

  @override
  String get debug_title => 'Debug';

  @override
  String get debug_workerLabel => 'Worker: ';

  @override
  String debug_workerLogsCount(int count) {
    return '$count logs';
  }

  @override
  String get debug_workerLogsEmptyMessage =>
      'Try changing filters or refreshing';

  @override
  String get debug_workerLogsEmptyTitle => 'No logs found';

  @override
  String get debug_workerLogsMenuTitle => 'Log Options';

  @override
  String get debug_workerLogsTitle => 'Worker Logs';

  @override
  String debug_workerLogsTitleDynamic(Object workerKey) {
    return 'Worker Logs: $workerKey';
  }

  @override
  String get debug_workerMenuTitle => 'Worker Menu';

  @override
  String get debug_workerPosition => 'Worker Position';

  @override
  String get debug_workerStatusTitle => 'Worker Status';

  @override
  String desktopAuthorization_error(String error) {
    return 'Authorization failed: $error';
  }

  @override
  String get desktopAuthorization_success => 'Authorization successful';

  @override
  String get desktopLogin_loggingIn => 'Logging in...';

  @override
  String get desktopLogin_scanInstruction =>
      'Scan the QR code shown on your desktop';

  @override
  String get desktopLogin_title => 'Desktop Login';

  @override
  String errorMessage(String message) {
    return 'Error: $message';
  }

  @override
  String get error_title => 'Error';

  @override
  String get instructionsTitle => 'Instructions:';

  @override
  String get invalidSystemTimeMessage =>
      'The device date/time is not synchronized. Enable automatic synchronization from network or Internet and try again.';

  @override
  String get invalidSystemTimeSubtitle => 'Sync Automatic Date and Time';

  @override
  String get invalidSystemTimeTips =>
      '  •  Set automatic date and time.\n  •  Verify correct time zone.\n  •  Restart device if the problem persists.';

  @override
  String get invalidSystemTimeTitle => 'Invalid System Time';

  @override
  String get locationDisabledMessage =>
      'To continue, location is required. Enable GPS and grant location permissions to the app.';

  @override
  String get locationDisabledSubtitle => 'Allow Location Access';

  @override
  String get locationDisabledTips =>
      '  •  Enable GPS (high accuracy if available).\n  •  Grant location permission to the app.\n  •  Ensure Google services are up to date.';

  @override
  String get locationDisabledTitle => 'Location Disabled';

  @override
  String get locationPermissionDeniedMessageAndroid =>
      'Location services are active, but the app does not have the necessary permissions. Grant location access from system settings to enable tracking.';

  @override
  String get locationPermissionDeniedMessageIos =>
      'Location services are active, but the app does not have the necessary permissions. Grant \"While Using the App\" from system settings to enable tracking.';

  @override
  String get locationPermissionDeniedSubtitleAndroid =>
      'Allow location permissions';

  @override
  String get locationPermissionDeniedSubtitleIos =>
      'Allow location permissions to continue';

  @override
  String get locationPermissionDeniedTipsAndroid =>
      '  •  Grant location access in Android settings.\n  •  Set high precision or use Google location services.\n  •  Check for battery saving restrictions on the app.';

  @override
  String get locationPermissionDeniedTipsIos =>
      '  •  Grant location access in iOS settings.\n  •  Ensure location services are enabled for the app.\n  •  Check for battery saving or privacy restrictions.';

  @override
  String get locationPermissionDeniedTitle => 'Location Permission Denied';

  @override
  String get noConnectionMessage =>
      'It seems that the device is not connected to the Internet.\nCheck Wi-Fi/Mobile Data and try again.';

  @override
  String get noConnectionSubtitle => 'Check Network or Airplane Mode';

  @override
  String get noConnectionTips =>
      '  •  Disable/enable Wi-Fi or mobile data.\n  •  Turn off airplane mode.\n  •  Restart the router or use another network.';

  @override
  String get noConnectionTitle => 'No Connection';

  @override
  String get offlineTimesheet => 'Offline Timesheet';

  @override
  String get openDateTimeSettings => 'Open Date/Time Settings';

  @override
  String get openGpsSettings => 'Open GPS Settings';

  @override
  String get openNetworkSettings => 'Open Network Settings';

  @override
  String get profile_buttons_stamp => 'Stamp Button';

  @override
  String get profile_buttons_stamp_sub =>
      'Customize the stamp button appearance';

  @override
  String get profile_buttons_title => 'Action Buttons';

  @override
  String get profile_customizations_buttons => 'Action Buttons';

  @override
  String get profile_customizations_buttons_sub =>
      'Modify button style and interaction';

  @override
  String get profile_customizations_language => 'Language';

  @override
  String get profile_customizations_navbar => 'Navigation Bar';

  @override
  String get profile_customizations_navbar_sub =>
      'Customize the navigation bar appearance';

  @override
  String get profile_customizations_theme => 'Theme';

  @override
  String get profile_customizations_theme_sub =>
      'Choose between light, dark, or system theme';

  @override
  String get profile_customizations_title => 'Customizations';

  @override
  String get profile_email_fallback => 'email@example.com';

  @override
  String get profile_language_en => 'English';

  @override
  String get profile_language_it => 'Italian';

  @override
  String get profile_logout_dialog_cancel => 'Cancel';

  @override
  String get profile_logout_dialog_confirm => 'Logout';

  @override
  String get profile_logout_dialog_message =>
      'Are you sure you want to log out?';

  @override
  String get profile_logout_dialog_title => 'Confirm Logout';

  @override
  String get profile_logout_dialog_warning_active_timestamp =>
      'Warning: you have an active timestamp. Proceeding with logout will stop the timestamp.';

  @override
  String get profile_menu_customizations => 'Customizations';

  @override
  String get profile_menu_customizations_sub => 'Customize your experience';

  @override
  String get profile_menu_logout => 'Logout';

  @override
  String get profile_menu_logout_sub => 'Disconnect your account';

  @override
  String get profile_menu_notifications => 'Notifications';

  @override
  String get profile_menu_notifications_sub => 'Customize your notifications';

  @override
  String get profile_menu_payslips => 'Payslips';

  @override
  String get profile_menu_payslips_sub => 'View your payslips';

  @override
  String get profile_menu_permissions => 'Permissions';

  @override
  String get profile_menu_permissions_sub => 'Manage your requests';

  @override
  String get profile_menu_support => 'Support';

  @override
  String get profile_menu_support_sub => 'Get help and assistance';

  @override
  String get profile_navbar_description =>
      'Customize the appearance of the main navigation bar. Choose the style you find most comfortable and intuitive.';

  @override
  String get profile_navbar_error => 'Error loading style';

  @override
  String get profile_navbar_preview_home => 'Home';

  @override
  String get profile_navbar_preview_profile => 'Profile';

  @override
  String get profile_navbar_style_attached => 'Attached';

  @override
  String get profile_navbar_style_dot => 'Dot';

  @override
  String get profile_navbar_style_rounded => 'Rounded';

  @override
  String get profile_navbar_style_standard => 'Standard';

  @override
  String get profile_navbar_title => 'Navigation Bar';

  @override
  String get profile_notifications_enable => 'Enable Notifications';

  @override
  String get profile_notifications_enable_sub =>
      'Receive push and local notifications';

  @override
  String profile_notifications_error(String message) {
    return 'Error: $message';
  }

  @override
  String get profile_notifications_shifts => 'Work Shifts';

  @override
  String get profile_notifications_shifts_sub =>
      'Reminders for shift start and end';

  @override
  String get profile_notifications_sound => 'Sounds';

  @override
  String get profile_notifications_sound_sub => 'Play sounds on receipt';

  @override
  String get profile_notifications_title => 'Notifications';

  @override
  String get profile_notifications_vibration => 'Vibration';

  @override
  String get profile_notifications_vibration_sub => 'Vibrate on receipt';

  @override
  String get profile_stamp_button_title => 'Stamp Button';

  @override
  String get profile_stamp_interaction => 'Button Interaction';

  @override
  String get profile_stamp_interaction_sub =>
      'Choose your preferred interaction type';

  @override
  String get profile_theme_colors => 'Theme & Colors';

  @override
  String get profile_theme_colors_sub => 'Light, dark, or automatic mode';

  @override
  String get profile_theme_customization => 'Effects Customization';

  @override
  String get profile_theme_customization_sub =>
      'Modify intensity and styles of effects';

  @override
  String get profile_theme_dark => 'Dark';

  @override
  String get profile_theme_effects => 'Visual Effects';

  @override
  String get profile_theme_effects_sub =>
      'Visual style of cards and components';

  @override
  String get profile_theme_font => 'Font';

  @override
  String get profile_theme_font_sub => 'Choose the app\'s typography';

  @override
  String get profile_theme_light => 'Light';

  @override
  String get profile_theme_system => 'System Default';

  @override
  String get profile_theme_system_sub => 'Automatically changes with device';

  @override
  String get profile_theme_title => 'Theme & Style';

  @override
  String get profile_userName_fallback => 'User Name';

  @override
  String get retry => 'Retry';

  @override
  String get serverUnreachableMessage =>
      'Could not reach the server. This could be a network issue, DNS block, or temporary service disruption.';

  @override
  String get serverUnreachableSubtitle => 'Check Internet Connection or DNS';

  @override
  String get serverUnreachableTips =>
      '  •  If using VPN or proxy, try disabling them.\n  •  Try switching networks or using a hotspot.';

  @override
  String get serverUnreachableTitle => 'Server Unreachable';

  @override
  String get support_categoryBug => 'Bug';

  @override
  String get support_categoryOther => 'Other';

  @override
  String get support_categorySuggestion => 'Suggestion';

  @override
  String get support_categoryTimestamp => 'Timestamp Problem';

  @override
  String get support_detailCategory => 'Category';

  @override
  String get support_detailDate => 'Date';

  @override
  String get support_detailDescription => 'Description';

  @override
  String get support_detailDeviceInfo => 'Device Info';

  @override
  String get support_detailStatus => 'Status';

  @override
  String get support_detailTitle => 'Issue Details';

  @override
  String get support_detailUser => 'User';

  @override
  String support_detailUserFallback(int userId) {
    return 'User #$userId';
  }

  @override
  String get support_deviceAppVersion => 'App Version';

  @override
  String get support_deviceBuildNumber => 'Build Number';

  @override
  String get support_deviceManufacturer => 'Manufacturer';

  @override
  String get support_deviceModel => 'Model';

  @override
  String get support_devicePlatform => 'Platform';

  @override
  String get support_deviceSdk => 'SDK';

  @override
  String get support_deviceVersion => 'Version';

  @override
  String get support_filterByCategory => 'Filter by category';

  @override
  String get support_filterByStatus => 'Filter by status';

  @override
  String get support_issuesEmpty => 'No issues reported yet';

  @override
  String get support_issuesNewTooltip => 'New Issue';

  @override
  String get support_issuesTitle => 'Issues';

  @override
  String get support_issuesTitleManage => 'Manage Issues';

  @override
  String get support_issuesTitleMy => 'My Issues';

  @override
  String get support_menuManageIssues => 'Manage Issues';

  @override
  String get support_menuManageIssuesSub => 'All reported issues';

  @override
  String get support_menuMyIssues => 'My Issues';

  @override
  String get support_menuMyIssuesSub => 'Your submitted issues';

  @override
  String get support_menuTitle => 'Support';

  @override
  String get support_reportCategoryLabel => 'Category';

  @override
  String get support_reportDescriptionHint => 'Describe the issue in detail...';

  @override
  String get support_reportDescriptionLabel => 'Description';

  @override
  String get support_reportSubmit => 'Submit Report';

  @override
  String get support_reportSubmitting => 'Submitting...';

  @override
  String get support_reportSuccessMessage =>
      'Thank you! Your report has been submitted. Our team will review it shortly.';

  @override
  String get support_reportSuccessTitle => 'Report Sent';

  @override
  String get support_reportTitle => 'Report Issue';

  @override
  String get support_reportTitleHint => 'Brief description of the issue';

  @override
  String get support_reportTitleLabel => 'Title';

  @override
  String get support_searchPlaceholder => 'Search issues...';

  @override
  String get support_sortNewest => 'Newest';

  @override
  String get support_sortOldest => 'Oldest';

  @override
  String get support_statusClosed => 'Closed';

  @override
  String get support_statusInProgress => 'In Progress';

  @override
  String get support_statusOpen => 'Open';

  @override
  String get support_statusResolved => 'Resolved';

  @override
  String get support_viewDetails => 'View details';

  @override
  String get systemHealth_title => 'System Health';
}
