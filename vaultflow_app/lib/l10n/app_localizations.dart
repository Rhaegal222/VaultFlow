import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:intl/intl.dart' as intl;

import 'app_localizations_en.dart';
import 'app_localizations_it.dart';

// ignore_for_file: type=lint

/// Callers can lookup localized strings with an instance of AppLocalizations
/// returned by `AppLocalizations.of(context)`.
///
/// Applications need to include `AppLocalizations.delegate()` in their app's
/// `localizationDelegates` list, and the locales they support in the app's
/// `supportedLocales` list. For example:
///
/// ```dart
/// import 'l10n/app_localizations.dart';
///
/// return MaterialApp(
///   localizationsDelegates: AppLocalizations.localizationsDelegates,
///   supportedLocales: AppLocalizations.supportedLocales,
///   home: MyApplicationHome(),
/// );
/// ```
///
/// ## Update pubspec.yaml
///
/// Please make sure to update your pubspec.yaml to include the following
/// packages:
///
/// ```yaml
/// dependencies:
///   # Internationalization support.
///   flutter_localizations:
///     sdk: flutter
///   intl: any # Use the pinned version from flutter_localizations
///
///   # Rest of dependencies
/// ```
///
/// ## iOS Applications
///
/// iOS applications define key application metadata, including supported
/// locales, in an Info.plist file that is built into the application bundle.
/// To configure the locales supported by your app, you’ll need to edit this
/// file.
///
/// First, open your project’s ios/Runner.xcworkspace Xcode workspace file.
/// Then, in the Project Navigator, open the Info.plist file under the Runner
/// project’s Runner folder.
///
/// Next, select the Information Property List item, select Add Item from the
/// Editor menu, then select Localizations from the pop-up menu.
///
/// Select and expand the newly-created Localizations item then, for each
/// locale your application supports, add a new item and select the locale
/// you wish to add from the pop-up menu in the Value field. This list should
/// be consistent with the languages listed in the AppLocalizations.supportedLocales
/// property.
abstract class AppLocalizations {
  AppLocalizations(String locale)
      : localeName = intl.Intl.canonicalizedLocale(locale.toString());

  final String localeName;

  static AppLocalizations? of(BuildContext context) {
    return Localizations.of<AppLocalizations>(context, AppLocalizations);
  }

  static const LocalizationsDelegate<AppLocalizations> delegate =
      _AppLocalizationsDelegate();

  /// A list of this localizations delegate along with the default localizations
  /// delegates.
  ///
  /// Returns a list of localizations delegates containing this delegate along with
  /// GlobalMaterialLocalizations.delegate, GlobalCupertinoLocalizations.delegate,
  /// and GlobalWidgetsLocalizations.delegate.
  ///
  /// Additional delegates can be added by appending to this list in
  /// MaterialApp. This list does not have to be used at all if a custom list
  /// of delegates is preferred or required.
  static const List<LocalizationsDelegate<dynamic>> localizationsDelegates =
      <LocalizationsDelegate<dynamic>>[
    delegate,
    GlobalMaterialLocalizations.delegate,
    GlobalCupertinoLocalizations.delegate,
    GlobalWidgetsLocalizations.delegate,
  ];

  /// A list of this localizations delegate's supported locales.
  static const List<Locale> supportedLocales = <Locale>[
    Locale('en'),
    Locale('it')
  ];

  /// No description provided for @allow.
  ///
  /// In en, this message translates to:
  /// **'Allow use'**
  String get allow;

  /// Back to login button
  ///
  /// In en, this message translates to:
  /// **'Back to Login'**
  String get auth_backToLogin;

  /// Email input label
  ///
  /// In en, this message translates to:
  /// **'Email'**
  String get auth_emailLabel;

  /// Email input placeholder
  ///
  /// In en, this message translates to:
  /// **'Enter email'**
  String get auth_emailPlaceholder;

  /// Go back button
  ///
  /// In en, this message translates to:
  /// **'Go Back'**
  String get auth_forgotPassword_backButton;

  /// New password input label
  ///
  /// In en, this message translates to:
  /// **'New Password'**
  String get auth_forgotPassword_newPasswordLabel;

  /// New password step subtitle
  ///
  /// In en, this message translates to:
  /// **'Enter your new password.'**
  String get auth_forgotPassword_newPasswordSubtitle;

  /// New password step title
  ///
  /// In en, this message translates to:
  /// **'New Password'**
  String get auth_forgotPassword_newPasswordTitle;

  /// Forgot password page title
  ///
  /// In en, this message translates to:
  /// **'Recover Password'**
  String get auth_forgotPassword_pageTitle;

  /// Recover step subtitle
  ///
  /// In en, this message translates to:
  /// **'Enter your email to receive the reset code.'**
  String get auth_forgotPassword_recoverSubtitle;

  /// Recover step title
  ///
  /// In en, this message translates to:
  /// **'Recover Password'**
  String get auth_forgotPassword_recoverTitle;

  /// Resend button
  ///
  /// In en, this message translates to:
  /// **'Resend'**
  String get auth_forgotPassword_resendButton;

  /// Resend button with timer
  ///
  /// In en, this message translates to:
  /// **'Resend ({seconds} s)'**
  String auth_forgotPassword_resendTimer(int seconds);

  /// Reset password button
  ///
  /// In en, this message translates to:
  /// **'Reset Password'**
  String get auth_forgotPassword_resetButton;

  /// Send code button
  ///
  /// In en, this message translates to:
  /// **'Send Code'**
  String get auth_forgotPassword_sendCodeButton;

  /// Success toast message
  ///
  /// In en, this message translates to:
  /// **'Password reset successfully'**
  String get auth_forgotPassword_successMessage;

  /// Success step subtitle
  ///
  /// In en, this message translates to:
  /// **'Your password has been successfully updated. You can now log in.'**
  String get auth_forgotPassword_successSubtitle;

  /// Success step title
  ///
  /// In en, this message translates to:
  /// **'Password Reset!'**
  String get auth_forgotPassword_successTitle;

  /// Verify code button
  ///
  /// In en, this message translates to:
  /// **'Verify Code'**
  String get auth_forgotPassword_verifyButton;

  /// Verify code input label
  ///
  /// In en, this message translates to:
  /// **'Verification Code'**
  String get auth_forgotPassword_verifyCodeLabel;

  /// Verify code step subtitle
  ///
  /// In en, this message translates to:
  /// **'Enter the code sent to your email.'**
  String get auth_forgotPassword_verifyCodeSubtitle;

  /// Verify code step title
  ///
  /// In en, this message translates to:
  /// **'Verify Code'**
  String get auth_forgotPassword_verifyCodeTitle;

  /// Title for the login screen
  ///
  /// In en, this message translates to:
  /// **'Login'**
  String get auth_loginTitle;

  /// Label for password input
  ///
  /// In en, this message translates to:
  /// **'Password'**
  String get auth_password;

  /// Label for 2FA code input
  ///
  /// In en, this message translates to:
  /// **'2FA Code'**
  String get auth_twoFactor_codeLabel;

  /// Error missing token
  ///
  /// In en, this message translates to:
  /// **'Error: Missing 2FA Token'**
  String get auth_twoFactor_errorMissingToken;

  /// Resend button text
  ///
  /// In en, this message translates to:
  /// **'Resend'**
  String get auth_twoFactor_resendButton;

  /// Resend button with timer
  ///
  /// In en, this message translates to:
  /// **'Resend ({seconds} s)'**
  String auth_twoFactor_resendTimer(int seconds);

  /// Subtitle for 2FA page
  ///
  /// In en, this message translates to:
  /// **'Enter the 6-digit code sent to your email'**
  String get auth_twoFactor_subtitle;

  /// Title for 2FA page
  ///
  /// In en, this message translates to:
  /// **'Two-Factor Authentication'**
  String get auth_twoFactor_title;

  /// Verify button text
  ///
  /// In en, this message translates to:
  /// **'Verify'**
  String get auth_twoFactor_verifyButton;

  /// Label for username input
  ///
  /// In en, this message translates to:
  /// **'Username'**
  String get auth_username;

  /// Title for access denied page
  ///
  /// In en, this message translates to:
  /// **'Access Denied'**
  String get common_accessDenied;

  /// Message for access denied page
  ///
  /// In en, this message translates to:
  /// **'You do not have the necessary permissions to view this page.'**
  String get common_accessDeniedMessage;

  /// Common back button label
  ///
  /// In en, this message translates to:
  /// **'Back'**
  String get common_back;

  /// Common cancel button label
  ///
  /// In en, this message translates to:
  /// **'Cancel'**
  String get common_cancel;

  /// Common close button label
  ///
  /// In en, this message translates to:
  /// **'Close'**
  String get common_close;

  /// Common confirm button label
  ///
  /// In en, this message translates to:
  /// **'Confirm'**
  String get common_confirm;

  /// Common error title
  ///
  /// In en, this message translates to:
  /// **'Error'**
  String get common_error;

  /// Navigation bar label for Home
  ///
  /// In en, this message translates to:
  /// **'Home'**
  String get common_home;

  /// Subtitle for access denied page
  ///
  /// In en, this message translates to:
  /// **'Insufficient Permissions'**
  String get common_insufficientPermissions;

  /// Common loading message
  ///
  /// In en, this message translates to:
  /// **'Loading...'**
  String get common_loading;

  /// Common ok button label
  ///
  /// In en, this message translates to:
  /// **'OK'**
  String get common_ok;

  /// Generic password label
  ///
  /// In en, this message translates to:
  /// **'Password'**
  String get common_password;

  /// Message shown during app bootstrap
  ///
  /// In en, this message translates to:
  /// **'Preparing...'**
  String get common_preparing;

  /// Navigation bar label for Profile
  ///
  /// In en, this message translates to:
  /// **'Profile'**
  String get common_profile;

  /// Message shown when an update is available
  ///
  /// In en, this message translates to:
  /// **'A new version of the application is available. Please update to get the latest features and fixes.'**
  String get common_update_available_message;

  /// Title for update available dialog
  ///
  /// In en, this message translates to:
  /// **'Update Available'**
  String get common_update_available_title;

  /// Label for update later button
  ///
  /// In en, this message translates to:
  /// **'Later'**
  String get common_update_later;

  /// Label for update now button
  ///
  /// In en, this message translates to:
  /// **'Update Now'**
  String get common_update_now;

  /// Version display string
  ///
  /// In en, this message translates to:
  /// **'Version {version}'**
  String common_version(String version);

  /// Generic error message shown in production
  ///
  /// In en, this message translates to:
  /// **'An unexpected error occurred. Please try again later or contact support.'**
  String get core_unexpected_error;

  /// Afternoon shift label
  ///
  /// In en, this message translates to:
  /// **'Afternoon'**
  String get dashboard_afternoon;

  /// Coming soon placeholder message
  ///
  /// In en, this message translates to:
  /// **'Feature coming soon...'**
  String get dashboard_comingSoon;

  /// Default fallback user name
  ///
  /// In en, this message translates to:
  /// **'User'**
  String get dashboard_defaultUser;

  /// Early exit confirmation dialog message
  ///
  /// In en, this message translates to:
  /// **'You are leaving at {now} before {scheduled}. Confirm?'**
  String dashboard_earlyExitMessage(String now, String scheduled);

  /// Early exit confirmation dialog title
  ///
  /// In en, this message translates to:
  /// **'Early exit'**
  String get dashboard_earlyExitTitle;

  /// Enter reason hint text
  ///
  /// In en, this message translates to:
  /// **'Enter the reason'**
  String get dashboard_enterReasonHint;

  /// Enter reason prompt message
  ///
  /// In en, this message translates to:
  /// **'Enter the reason for the justification'**
  String get dashboard_enterReasonMessage;

  /// Greeting message with user name
  ///
  /// In en, this message translates to:
  /// **'Welcome back,'**
  String get dashboard_greeting;

  /// Afternoon greeting
  ///
  /// In en, this message translates to:
  /// **'Good afternoon,'**
  String get dashboard_greeting_afternoon;

  /// Evening greeting
  ///
  /// In en, this message translates to:
  /// **'Good evening,'**
  String get dashboard_greeting_evening;

  /// Morning greeting
  ///
  /// In en, this message translates to:
  /// **'Good morning,'**
  String get dashboard_greeting_morning;

  /// Duration in hours
  ///
  /// In en, this message translates to:
  /// **'{hours}h'**
  String dashboard_hours(int hours);

  /// Duration in hours and minutes
  ///
  /// In en, this message translates to:
  /// **'{hours}h {minutes}m'**
  String dashboard_hoursMinutes(int hours, int minutes);

  /// Justification required dialog message
  ///
  /// In en, this message translates to:
  /// **'The system requires a justification for the exit (e.g., Overtime).'**
  String get dashboard_justificationRequiredMessage;

  /// Justification required dialog title
  ///
  /// In en, this message translates to:
  /// **'Justification required'**
  String get dashboard_justificationRequiredTitle;

  /// Success message after saving justification
  ///
  /// In en, this message translates to:
  /// **'Justification saved'**
  String get dashboard_justificationSaved;

  /// Justify arrival delay dialog title
  ///
  /// In en, this message translates to:
  /// **'Justify Delay'**
  String get dashboard_justifyDelayTitle;

  /// Justify exit dialog title
  ///
  /// In en, this message translates to:
  /// **'Justify Exit'**
  String get dashboard_justifyExitTitle;

  /// Desktop access menu item label
  ///
  /// In en, this message translates to:
  /// **'Desktop Access'**
  String get dashboard_menuDesktopAccess;

  /// Desktop access menu item subtitle
  ///
  /// In en, this message translates to:
  /// **'Scan QR Code to access'**
  String get dashboard_menuDesktopAccessSub;

  /// Update app menu item label
  ///
  /// In en, this message translates to:
  /// **'Update App'**
  String get dashboard_menuUpdateApp;

  /// Update app menu item subtitle
  ///
  /// In en, this message translates to:
  /// **'Update app to the latest version'**
  String get dashboard_menuUpdateAppSub;

  /// Morning shift label
  ///
  /// In en, this message translates to:
  /// **'Morning'**
  String get dashboard_morning;

  /// Message when schedule configuration is missing
  ///
  /// In en, this message translates to:
  /// **'Configuration not available'**
  String get dashboard_noSchedule;

  /// Validation error for empty reason
  ///
  /// In en, this message translates to:
  /// **'The reason is required'**
  String get dashboard_reasonRequired;

  /// Validation error for short reason
  ///
  /// In en, this message translates to:
  /// **'Reason too short (min 3 characters)'**
  String get dashboard_reasonTooShort;

  /// Schedule summary for multiple slots
  ///
  /// In en, this message translates to:
  /// **'{count} time slots'**
  String dashboard_scheduleSummaryMultiple(int count);

  /// Schedule summary for single slot
  ///
  /// In en, this message translates to:
  /// **'{start} - {end} • {duration}'**
  String dashboard_scheduleSummaryOne(
      String start, String end, String duration);

  /// Schedule summary for two slots
  ///
  /// In en, this message translates to:
  /// **'Schedule: {morningStart}-{morningEnd} and {afternoonStart}-{afternoonEnd}'**
  String dashboard_scheduleSummaryTwo(String morningStart, String morningEnd,
      String afternoonStart, String afternoonEnd);

  /// Title for work schedule card
  ///
  /// In en, this message translates to:
  /// **'Work Schedule'**
  String get dashboard_scheduleTitle;

  /// Generic shift label with number
  ///
  /// In en, this message translates to:
  /// **'Shift {number}'**
  String dashboard_shift(int number);

  /// Number of shifts label
  ///
  /// In en, this message translates to:
  /// **'Shifts'**
  String get dashboard_shifts;

  /// Time slots section title
  ///
  /// In en, this message translates to:
  /// **'Time slots'**
  String get dashboard_timeSlots;

  /// Title for the dashboard screen
  ///
  /// In en, this message translates to:
  /// **'Dashboard'**
  String get dashboard_title;

  /// Total working hours label
  ///
  /// In en, this message translates to:
  /// **'Total hours'**
  String get dashboard_totalHours;

  /// Placeholder for unknown user name
  ///
  /// In en, this message translates to:
  /// **'Guest'**
  String get dashboard_user_placeholder;

  /// Cancel button label
  ///
  /// In en, this message translates to:
  /// **'Cancel'**
  String get debug_access_cancel;

  /// Error message when password is wrong
  ///
  /// In en, this message translates to:
  /// **'Access Denied ❌'**
  String get debug_access_denied;

  /// Success message when debug mode is unlocked
  ///
  /// In en, this message translates to:
  /// **'Debug Mode Unlocked 🔓'**
  String get debug_access_success;

  /// Title for debug access dialog
  ///
  /// In en, this message translates to:
  /// **'Debug Access'**
  String get debug_access_title;

  /// Unlock button label using password
  ///
  /// In en, this message translates to:
  /// **'Unlock'**
  String get debug_access_unlock;

  /// Title of active workers section
  ///
  /// In en, this message translates to:
  /// **'ACTIVE'**
  String get debug_activeWorkers;

  /// Text shown when address is unavailable
  ///
  /// In en, this message translates to:
  /// **'Address unavailable'**
  String get debug_addressUnavailable;

  /// No description provided for @debug_cancelAction.
  ///
  /// In en, this message translates to:
  /// **'Cancel'**
  String get debug_cancelAction;

  /// No description provided for @debug_cancelWorkerAction.
  ///
  /// In en, this message translates to:
  /// **'cancellation'**
  String get debug_cancelWorkerAction;

  /// No description provided for @debug_cancelWorkerTitle.
  ///
  /// In en, this message translates to:
  /// **'Cancel Worker'**
  String get debug_cancelWorkerTitle;

  /// Clear logs action
  ///
  /// In en, this message translates to:
  /// **'Clear Logs'**
  String get debug_clearLogs;

  /// No description provided for @debug_clearLogsConfirmation.
  ///
  /// In en, this message translates to:
  /// **'Are you sure you want to clear all logs?'**
  String get debug_clearLogsConfirmation;

  /// Tooltip for clear logs button
  ///
  /// In en, this message translates to:
  /// **'Clear Logs'**
  String get debug_clearLogsTooltip;

  /// No description provided for @debug_confirmWorkerAction.
  ///
  /// In en, this message translates to:
  /// **'Do you confirm the {action} of the worker?\n\n'**
  String debug_confirmWorkerAction(Object action);

  /// Copy logs action
  ///
  /// In en, this message translates to:
  /// **'Copy Logs'**
  String get debug_copyLogs;

  /// Tooltip for copy to clipboard action
  ///
  /// In en, this message translates to:
  /// **'Copy'**
  String get debug_copyToClipboard;

  /// Title of the current position marker
  ///
  /// In en, this message translates to:
  /// **'Current Position'**
  String get debug_currentPosition;

  /// Message when no data is found
  ///
  /// In en, this message translates to:
  /// **'No data'**
  String get debug_database_noData;

  /// Detailed message when table has no data
  ///
  /// In en, this message translates to:
  /// **'Table \"{tableName}\" contains no data'**
  String debug_database_noDataMessage(String tableName);

  /// Label for open filters button
  ///
  /// In en, this message translates to:
  /// **'Open Filters'**
  String get debug_database_openFilters;

  /// Label for records section
  ///
  /// In en, this message translates to:
  /// **'Records'**
  String get debug_database_records;

  /// Count of loaded records
  ///
  /// In en, this message translates to:
  /// **'{count} loaded'**
  String debug_database_recordsCount(int count);

  /// Message to select a table
  ///
  /// In en, this message translates to:
  /// **'Select a table'**
  String get debug_database_selectTable;

  /// Detailed message to select a table
  ///
  /// In en, this message translates to:
  /// **'Open filters to select a table to view'**
  String get debug_database_selectTableMessage;

  /// Title for Database Inspector page
  ///
  /// In en, this message translates to:
  /// **'Database Inspector'**
  String get debug_database_title;

  /// No description provided for @debug_dateToday.
  ///
  /// In en, this message translates to:
  /// **'Today'**
  String get debug_dateToday;

  /// No description provided for @debug_dateYesterday.
  ///
  /// In en, this message translates to:
  /// **'Yesterday'**
  String get debug_dateYesterday;

  /// Label for birth date control
  ///
  /// In en, this message translates to:
  /// **'Birth Date'**
  String get debug_datetime_labelBirthDate;

  /// Label for date in combination
  ///
  /// In en, this message translates to:
  /// **'Date'**
  String get debug_datetime_labelDate;

  /// Label for deadline date control
  ///
  /// In en, this message translates to:
  /// **'Deadline Date'**
  String get debug_datetime_labelDeadline;

  /// Label for start time control
  ///
  /// In en, this message translates to:
  /// **'Start Time'**
  String get debug_datetime_labelStartTime;

  /// Label for time in combination
  ///
  /// In en, this message translates to:
  /// **'Time'**
  String get debug_datetime_labelTime;

  /// Section title for combinations
  ///
  /// In en, this message translates to:
  /// **'COMBINATIONS'**
  String get debug_datetime_sectionCombinations;

  /// Section title for date selection
  ///
  /// In en, this message translates to:
  /// **'DATE SELECTION'**
  String get debug_datetime_sectionDate;

  /// Section title for time selection
  ///
  /// In en, this message translates to:
  /// **'TIME SELECTION'**
  String get debug_datetime_sectionTime;

  /// Subtitle for date selection
  ///
  /// In en, this message translates to:
  /// **'Select a date'**
  String get debug_datetime_subtitleSelectDate;

  /// Subtitle for time selection
  ///
  /// In en, this message translates to:
  /// **'Select time'**
  String get debug_datetime_subtitleSelectTime;

  /// Subtitle for deadline within 30 days
  ///
  /// In en, this message translates to:
  /// **'Within 30 days'**
  String get debug_datetime_subtitleWithin30Days;

  /// Title for Date & Time debug page
  ///
  /// In en, this message translates to:
  /// **'Date & Time'**
  String get debug_datetime_title;

  /// Delete all workers action
  ///
  /// In en, this message translates to:
  /// **'Delete All Workers'**
  String get debug_deleteAllWorkers;

  /// Delete action
  ///
  /// In en, this message translates to:
  /// **'Delete'**
  String get debug_display_actionDelete;

  /// Export action
  ///
  /// In en, this message translates to:
  /// **'Export'**
  String get debug_display_actionExport;

  /// Action chips filled description
  ///
  /// In en, this message translates to:
  /// **'Filled variant'**
  String get debug_display_actionFilledDesc;

  /// Action chips filled label
  ///
  /// In en, this message translates to:
  /// **'Action Chips Filled'**
  String get debug_display_actionFilledLabel;

  /// Filter action
  ///
  /// In en, this message translates to:
  /// **'Filter'**
  String get debug_display_actionFilter;

  /// Action chips outline description
  ///
  /// In en, this message translates to:
  /// **'For toolbar actions'**
  String get debug_display_actionOutlineDesc;

  /// Action chips outline label
  ///
  /// In en, this message translates to:
  /// **'Action Chips Outline'**
  String get debug_display_actionOutlineLabel;

  /// Save action
  ///
  /// In en, this message translates to:
  /// **'Save'**
  String get debug_display_actionSave;

  /// Share action
  ///
  /// In en, this message translates to:
  /// **'Share'**
  String get debug_display_actionShare;

  /// Sort action
  ///
  /// In en, this message translates to:
  /// **'Sort'**
  String get debug_display_actionSort;

  /// Group with overflow label
  ///
  /// In en, this message translates to:
  /// **'Group with overflow'**
  String get debug_display_avatarOverflow;

  /// Group with overflow description
  ///
  /// In en, this message translates to:
  /// **'6 members, show 4 + counter'**
  String get debug_display_avatarOverflowDesc;

  /// Different sizes label
  ///
  /// In en, this message translates to:
  /// **'Different sizes'**
  String get debug_display_avatarSizes;

  /// Different sizes description
  ///
  /// In en, this message translates to:
  /// **'Small, medium and large avatars'**
  String get debug_display_avatarSizesDesc;

  /// Small group avatar label
  ///
  /// In en, this message translates to:
  /// **'Small group'**
  String get debug_display_avatarSmall;

  /// Small group avatar description
  ///
  /// In en, this message translates to:
  /// **'Three team members'**
  String get debug_display_avatarSmallDesc;

  /// Badge with dot label
  ///
  /// In en, this message translates to:
  /// **'Badge with Dot'**
  String get debug_display_badgeDot;

  /// Badge with dot description
  ///
  /// In en, this message translates to:
  /// **'Variant with colored dot'**
  String get debug_display_badgeDotDesc;

  /// Filled badge label
  ///
  /// In en, this message translates to:
  /// **'Filled Badge'**
  String get debug_display_badgeFilled;

  /// Filled badge description
  ///
  /// In en, this message translates to:
  /// **'Colored background with contrasted text'**
  String get debug_display_badgeFilledDesc;

  /// Outline badge label
  ///
  /// In en, this message translates to:
  /// **'Outline Badge'**
  String get debug_display_badgeOutline;

  /// Outline badge description
  ///
  /// In en, this message translates to:
  /// **'Colored border with text'**
  String get debug_display_badgeOutlineDesc;

  /// Disabled chip description
  ///
  /// In en, this message translates to:
  /// **'isEnabled: false'**
  String get debug_display_chipDisabledDesc;

  /// Disabled chip label
  ///
  /// In en, this message translates to:
  /// **'Disabled chip'**
  String get debug_display_chipDisabledLabel;

  /// Filter chips description
  ///
  /// In en, this message translates to:
  /// **'New component with FilterOption'**
  String get debug_display_chipFilterDesc;

  /// Filter chips with horizontal scroll label
  ///
  /// In en, this message translates to:
  /// **'Filter Chips with horizontal scroll'**
  String get debug_display_chipFilterLabel;

  /// Chips without icons description
  ///
  /// In en, this message translates to:
  /// **'Text only, horizontal scroll'**
  String get debug_display_chipNoIconDesc;

  /// Chips without icons label
  ///
  /// In en, this message translates to:
  /// **'Chips without icons'**
  String get debug_display_chipNoIconLabel;

  /// Empty folder message
  ///
  /// In en, this message translates to:
  /// **'There are no files in this folder'**
  String get debug_display_emptyFolderMessage;

  /// Empty folder title
  ///
  /// In en, this message translates to:
  /// **'Empty folder'**
  String get debug_display_emptyFolderTitle;

  /// Empty search message
  ///
  /// In en, this message translates to:
  /// **'Try modifying the search filters'**
  String get debug_display_emptySearchMessage;

  /// Empty search title
  ///
  /// In en, this message translates to:
  /// **'No results'**
  String get debug_display_emptySearchTitle;

  /// Create task action
  ///
  /// In en, this message translates to:
  /// **'Create Task'**
  String get debug_display_emptyTaskAction;

  /// Empty task message
  ///
  /// In en, this message translates to:
  /// **'Create your first task to start organizing your work'**
  String get debug_display_emptyTaskMessage;

  /// Empty task title
  ///
  /// In en, this message translates to:
  /// **'No tasks available'**
  String get debug_display_emptyTaskTitle;

  /// Active filter option
  ///
  /// In en, this message translates to:
  /// **'Active'**
  String get debug_display_filterActive;

  /// All tasks filter option
  ///
  /// In en, this message translates to:
  /// **'All Tasks'**
  String get debug_display_filterAllTasks;

  /// Archived filter option
  ///
  /// In en, this message translates to:
  /// **'Archived'**
  String get debug_display_filterArchived;

  /// This month filter option
  ///
  /// In en, this message translates to:
  /// **'This Month'**
  String get debug_display_filterMonth;

  /// Filter tasks label
  ///
  /// In en, this message translates to:
  /// **'Filter tasks'**
  String get debug_display_filterTasks;

  /// Today filter option
  ///
  /// In en, this message translates to:
  /// **'Today'**
  String get debug_display_filterToday;

  /// This week filter option
  ///
  /// In en, this message translates to:
  /// **'This Week'**
  String get debug_display_filterWeek;

  /// Add button label
  ///
  /// In en, this message translates to:
  /// **'Add'**
  String get debug_display_projectAdd;

  /// All task filter
  ///
  /// In en, this message translates to:
  /// **'All Task'**
  String get debug_display_projectAllTask;

  /// Example project name
  ///
  /// In en, this message translates to:
  /// **'Pizza & Pints App'**
  String get debug_display_projectName;

  /// On-going filter
  ///
  /// In en, this message translates to:
  /// **'On-going'**
  String get debug_display_projectOngoing;

  /// Progress label
  ///
  /// In en, this message translates to:
  /// **'Progress'**
  String get debug_display_projectProgress;

  /// Project tasks count
  ///
  /// In en, this message translates to:
  /// **'14 of 22 tasks'**
  String get debug_display_projectTasks;

  /// Section title for action chips
  ///
  /// In en, this message translates to:
  /// **'ACTION CHIPS'**
  String get debug_display_sectionActionChips;

  /// Section title for avatar groups
  ///
  /// In en, this message translates to:
  /// **'AVATAR GROUPS'**
  String get debug_display_sectionAvatars;

  /// Section title for status badges
  ///
  /// In en, this message translates to:
  /// **'STATUS BADGES'**
  String get debug_display_sectionBadges;

  /// Section title for combined examples
  ///
  /// In en, this message translates to:
  /// **'COMBINED EXAMPLES'**
  String get debug_display_sectionCombined;

  /// Section title for empty states
  ///
  /// In en, this message translates to:
  /// **'EMPTY STATES'**
  String get debug_display_sectionEmpty;

  /// Section title for filter chips
  ///
  /// In en, this message translates to:
  /// **'FILTER CHIPS'**
  String get debug_display_sectionFilterChips;

  /// Section title for timeline sections
  ///
  /// In en, this message translates to:
  /// **'TIMELINE SECTIONS'**
  String get debug_display_sectionTimeline;

  /// Completed status
  ///
  /// In en, this message translates to:
  /// **'Completed'**
  String get debug_display_statusCompleted;

  /// High status
  ///
  /// In en, this message translates to:
  /// **'High'**
  String get debug_display_statusHigh;

  /// In progress status
  ///
  /// In en, this message translates to:
  /// **'In Progress'**
  String get debug_display_statusInProgress;

  /// In work status (lowercase)
  ///
  /// In en, this message translates to:
  /// **'in work'**
  String get debug_display_statusInWork;

  /// Low status
  ///
  /// In en, this message translates to:
  /// **'Low'**
  String get debug_display_statusLow;

  /// Medium status
  ///
  /// In en, this message translates to:
  /// **'Medium'**
  String get debug_display_statusMedium;

  /// To-do status
  ///
  /// In en, this message translates to:
  /// **'To Do'**
  String get debug_display_statusTodo;

  /// Design team name
  ///
  /// In en, this message translates to:
  /// **'Design Team'**
  String get debug_display_teamDesign;

  /// Development team name with member count
  ///
  /// In en, this message translates to:
  /// **'Development Team (6 members)'**
  String get debug_display_teamDevelopment;

  /// Client meeting event
  ///
  /// In en, this message translates to:
  /// **'Client Meeting'**
  String get debug_display_timelineMeeting;

  /// Design review event
  ///
  /// In en, this message translates to:
  /// **'Design Review'**
  String get debug_display_timelineReview;

  /// Team standup event
  ///
  /// In en, this message translates to:
  /// **'Team Standup'**
  String get debug_display_timelineStandup;

  /// Title for Display & Tags debug page
  ///
  /// In en, this message translates to:
  /// **'Display & Tags'**
  String get debug_display_title;

  /// No description provided for @debug_errorPrefix.
  ///
  /// In en, this message translates to:
  /// **'Error: {message}'**
  String debug_errorPrefix(Object message);

  /// Interval format in hours
  ///
  /// In en, this message translates to:
  /// **'Every {hours} {hours, plural, =1{hour} other{hours}}'**
  String debug_everyHours(int hours);

  /// Interval format in minutes
  ///
  /// In en, this message translates to:
  /// **'Every {minutes} minutes'**
  String debug_everyMinutes(int minutes);

  /// No description provided for @debug_filter_fromDateLabel.
  ///
  /// In en, this message translates to:
  /// **'From'**
  String get debug_filter_fromDateLabel;

  /// No description provided for @debug_filter_limitLabel.
  ///
  /// In en, this message translates to:
  /// **'Limit: {count}'**
  String debug_filter_limitLabel(Object count);

  /// No description provided for @debug_filter_logLevelLabel.
  ///
  /// In en, this message translates to:
  /// **'Log Level'**
  String get debug_filter_logLevelLabel;

  /// No description provided for @debug_filter_searchLabel.
  ///
  /// In en, this message translates to:
  /// **'Search'**
  String get debug_filter_searchLabel;

  /// No description provided for @debug_filter_searchPlaceholder.
  ///
  /// In en, this message translates to:
  /// **'Search logs...'**
  String get debug_filter_searchPlaceholder;

  /// No description provided for @debug_filter_selectedCount.
  ///
  /// In en, this message translates to:
  /// **'{count} selected'**
  String debug_filter_selectedCount(Object count);

  /// No description provided for @debug_filter_sortNewest.
  ///
  /// In en, this message translates to:
  /// **'Newest'**
  String get debug_filter_sortNewest;

  /// No description provided for @debug_filter_sortOldest.
  ///
  /// In en, this message translates to:
  /// **'Oldest'**
  String get debug_filter_sortOldest;

  /// No description provided for @debug_filter_toDateLabel.
  ///
  /// In en, this message translates to:
  /// **'To'**
  String get debug_filter_toDateLabel;

  /// No description provided for @debug_forceRunAction.
  ///
  /// In en, this message translates to:
  /// **'forced execution'**
  String get debug_forceRunAction;

  /// No description provided for @debug_forceRunTitle.
  ///
  /// In en, this message translates to:
  /// **'Force Run'**
  String get debug_forceRunTitle;

  /// Time ago in days
  ///
  /// In en, this message translates to:
  /// **'{days}d ago'**
  String debug_foreground_daysAgo(int days);

  /// Button to force GPS tracking
  ///
  /// In en, this message translates to:
  /// **'Force GPS'**
  String get debug_foreground_forceGps;

  /// Label for GPS tracking interval
  ///
  /// In en, this message translates to:
  /// **'GPS Interval'**
  String get debug_foreground_gpsInterval;

  /// Label for number of GPS positions sent
  ///
  /// In en, this message translates to:
  /// **'Positions Sent'**
  String get debug_foreground_gpsSent;

  /// Time ago in hours
  ///
  /// In en, this message translates to:
  /// **'{hours}h ago'**
  String debug_foreground_hoursAgo(int hours);

  /// GPS interval in hours
  ///
  /// In en, this message translates to:
  /// **'Every {hours} hour'**
  String debug_foreground_intervalHours(int hours);

  /// GPS interval in minutes
  ///
  /// In en, this message translates to:
  /// **'Every {minutes} min'**
  String debug_foreground_intervalMinutes(int minutes);

  /// Label for last GPS send timestamp
  ///
  /// In en, this message translates to:
  /// **'Last GPS'**
  String get debug_foreground_lastGps;

  /// Label for last status
  ///
  /// In en, this message translates to:
  /// **'Last Status'**
  String get debug_foreground_lastStatus;

  /// Time ago in minutes
  ///
  /// In en, this message translates to:
  /// **'{minutes}m ago'**
  String debug_foreground_minutesAgo(int minutes);

  /// Text when something never happened
  ///
  /// In en, this message translates to:
  /// **'Never'**
  String get debug_foreground_never;

  /// Time ago in seconds
  ///
  /// In en, this message translates to:
  /// **'{seconds}s ago'**
  String debug_foreground_secondsAgo(int seconds);

  /// Loading state for GPS sending
  ///
  /// In en, this message translates to:
  /// **'Sending GPS...'**
  String get debug_foreground_sendingGps;

  /// Button to start foreground service
  ///
  /// In en, this message translates to:
  /// **'Start Service'**
  String get debug_foreground_startService;

  /// Status when foreground service is running
  ///
  /// In en, this message translates to:
  /// **'RUNNING'**
  String get debug_foreground_statusRunning;

  /// Status when foreground service is stopped
  ///
  /// In en, this message translates to:
  /// **'STOPPED'**
  String get debug_foreground_statusStopped;

  /// Button to stop foreground service
  ///
  /// In en, this message translates to:
  /// **'Stop Service'**
  String get debug_foreground_stopService;

  /// Subtitle for foreground service debug card
  ///
  /// In en, this message translates to:
  /// **'GPS Tracking in Background'**
  String get debug_foreground_subtitle;

  /// Title for foreground service debug card
  ///
  /// In en, this message translates to:
  /// **'Foreground Service'**
  String get debug_foreground_title;

  /// Label for HTTP body
  ///
  /// In en, this message translates to:
  /// **'Body'**
  String get debug_httpLog_body;

  /// Label for error code
  ///
  /// In en, this message translates to:
  /// **'Error Code'**
  String get debug_httpLog_errorCode;

  /// Label for HTTP headers
  ///
  /// In en, this message translates to:
  /// **'Headers'**
  String get debug_httpLog_headers;

  /// Label for HTTP method
  ///
  /// In en, this message translates to:
  /// **'Method'**
  String get debug_httpLog_method;

  /// Section title for HTTP request details
  ///
  /// In en, this message translates to:
  /// **'Request'**
  String get debug_httpLog_request;

  /// Section title for HTTP response details
  ///
  /// In en, this message translates to:
  /// **'Response'**
  String get debug_httpLog_response;

  /// Label for server error message
  ///
  /// In en, this message translates to:
  /// **'Server Message'**
  String get debug_httpLog_serverMessage;

  /// Label for HTTP status code
  ///
  /// In en, this message translates to:
  /// **'Status Code'**
  String get debug_httpLog_statusCode;

  /// Title of inactive workers section
  ///
  /// In en, this message translates to:
  /// **'UNSCHEDULED'**
  String get debug_inactiveWorkers;

  /// Subtitle of inactive workers section
  ///
  /// In en, this message translates to:
  /// **'{count} inactive workers'**
  String debug_inactiveWorkersSubtitle(int count);

  /// Initial text for text control
  ///
  /// In en, this message translates to:
  /// **'Initial text'**
  String get debug_inputs_initialText;

  /// Label for attachments field
  ///
  /// In en, this message translates to:
  /// **'Attachments'**
  String get debug_inputs_labelAttachments;

  /// Label for disabled field
  ///
  /// In en, this message translates to:
  /// **'Disabled Field'**
  String get debug_inputs_labelDisabled;

  /// Label for password field
  ///
  /// In en, this message translates to:
  /// **'Password'**
  String get debug_inputs_labelPassword;

  /// Label for textarea field
  ///
  /// In en, this message translates to:
  /// **'Textarea'**
  String get debug_inputs_labelTextarea;

  /// Label for username field
  ///
  /// In en, this message translates to:
  /// **'Username'**
  String get debug_inputs_labelUsername;

  /// Text for non-editable field
  ///
  /// In en, this message translates to:
  /// **'Not editable'**
  String get debug_inputs_notEditable;

  /// Placeholder for textarea field
  ///
  /// In en, this message translates to:
  /// **'Write your notes here...'**
  String get debug_inputs_placeholderTextarea;

  /// Placeholder for username field
  ///
  /// In en, this message translates to:
  /// **'e.g., John Doe'**
  String get debug_inputs_placeholderUsername;

  /// Section title for attachments
  ///
  /// In en, this message translates to:
  /// **'ATTACHMENTS'**
  String get debug_inputs_sectionAttachments;

  /// Section title for base fields
  ///
  /// In en, this message translates to:
  /// **'BASE FIELDS'**
  String get debug_inputs_sectionBase;

  /// Section title for textarea
  ///
  /// In en, this message translates to:
  /// **'TEXTAREA'**
  String get debug_inputs_sectionTextarea;

  /// Example text for textarea
  ///
  /// In en, this message translates to:
  /// **'This is a textarea example.\\nYou can freely add line breaks.'**
  String get debug_inputs_textareaExample;

  /// Title for Inputs & File debug page
  ///
  /// In en, this message translates to:
  /// **'Input & File'**
  String get debug_inputs_title;

  /// No description provided for @debug_irreversibleAction.
  ///
  /// In en, this message translates to:
  /// **'This action cannot be undone.'**
  String get debug_irreversibleAction;

  /// Cancel button label
  ///
  /// In en, this message translates to:
  /// **'Cancel'**
  String get debug_layout_buttonCancel;

  /// Delete account button label
  ///
  /// In en, this message translates to:
  /// **'Delete Account'**
  String get debug_layout_buttonDelete;

  /// Disabled action button label
  ///
  /// In en, this message translates to:
  /// **'Disabled Action'**
  String get debug_layout_buttonDisabled;

  /// Help button label
  ///
  /// In en, this message translates to:
  /// **'Need help?'**
  String get debug_layout_buttonHelp;

  /// Save changes button label
  ///
  /// In en, this message translates to:
  /// **'Save Changes'**
  String get debug_layout_buttonSave;

  /// Left canvas button label
  ///
  /// In en, this message translates to:
  /// **'Canvas Left'**
  String get debug_layout_canvasLeft;

  /// Right canvas button label
  ///
  /// In en, this message translates to:
  /// **'Canvas Right'**
  String get debug_layout_canvasRight;

  /// Show advanced details label
  ///
  /// In en, this message translates to:
  /// **'Show Advanced Details'**
  String get debug_layout_customAdvanced;

  /// Advanced details content
  ///
  /// In en, this message translates to:
  /// **'These are the advanced details that were hidden. You can insert any widget here.'**
  String get debug_layout_customAdvancedContent;

  /// Attachments section label
  ///
  /// In en, this message translates to:
  /// **'Attachments Section'**
  String get debug_layout_customFile;

  /// Attach file label
  ///
  /// In en, this message translates to:
  /// **'Attach file'**
  String get debug_layout_customFileLabel;

  /// Details with label control label
  ///
  /// In en, this message translates to:
  /// **'Details with Label'**
  String get debug_layout_customLabel;

  /// Details with label content
  ///
  /// In en, this message translates to:
  /// **'Example content with \\\"Pillow\\\" label.'**
  String get debug_layout_customLabelContent;

  /// Show textarea label
  ///
  /// In en, this message translates to:
  /// **'Show Textarea'**
  String get debug_layout_customTextarea;

  /// Nested textarea label
  ///
  /// In en, this message translates to:
  /// **'Nested textarea'**
  String get debug_layout_customTextareaLabel;

  /// Profile settings navigation label
  ///
  /// In en, this message translates to:
  /// **'Profile Settings'**
  String get debug_layout_navSettings;

  /// Profile settings navigation subtitle
  ///
  /// In en, this message translates to:
  /// **'Edit your personal information'**
  String get debug_layout_navSettingsSub;

  /// Offcanvas panel content
  ///
  /// In en, this message translates to:
  /// **'This is example content centered vertically and horizontally.'**
  String get debug_layout_offcanvasContent;

  /// Offcanvas panel title
  ///
  /// In en, this message translates to:
  /// **'Offcanvas Panel'**
  String get debug_layout_offcanvasTitle;

  /// Pillow label text
  ///
  /// In en, this message translates to:
  /// **'Pillow'**
  String get debug_layout_pillowLabel;

  /// Optional pillow text
  ///
  /// In en, this message translates to:
  /// **'Optional'**
  String get debug_layout_pillowOptional;

  /// Section title for base layout
  ///
  /// In en, this message translates to:
  /// **'BASE LAYOUT'**
  String get debug_layout_sectionBase;

  /// Section title for buttons
  ///
  /// In en, this message translates to:
  /// **'BUTTONS'**
  String get debug_layout_sectionButtons;

  /// Section title for custom controls
  ///
  /// In en, this message translates to:
  /// **'CUSTOM CONTROLS'**
  String get debug_layout_sectionCustom;

  /// Approve swipe action
  ///
  /// In en, this message translates to:
  /// **'Approve'**
  String get debug_layout_swipeApprove;

  /// Swipe element label
  ///
  /// In en, this message translates to:
  /// **'Swipe element'**
  String get debug_layout_swipeLabel;

  /// Reject swipe action
  ///
  /// In en, this message translates to:
  /// **'Reject'**
  String get debug_layout_swipeReject;

  /// Swipe element subtitle
  ///
  /// In en, this message translates to:
  /// **'Drag left/right, long-press to select'**
  String get debug_layout_swipeSubtitle;

  /// Title for Layout & Actions debug page
  ///
  /// In en, this message translates to:
  /// **'Layout & Actions'**
  String get debug_layout_title;

  /// Text for background synchronization
  ///
  /// In en, this message translates to:
  /// **'Background synchronization...'**
  String get debug_loaders_backgroundSync;

  /// Text for completed progress
  ///
  /// In en, this message translates to:
  /// **'completed'**
  String get debug_loaders_completed;

  /// Label for animated loading
  ///
  /// In en, this message translates to:
  /// **'Animated loading'**
  String get debug_loaders_labelAnimated;

  /// Label for data update
  ///
  /// In en, this message translates to:
  /// **'Data update'**
  String get debug_loaders_labelDataUpdate;

  /// Label for download in progress
  ///
  /// In en, this message translates to:
  /// **'Download in progress'**
  String get debug_loaders_labelDownload;

  /// Label for loading
  ///
  /// In en, this message translates to:
  /// **'Loading'**
  String get debug_loaders_labelLoading;

  /// Label for processing
  ///
  /// In en, this message translates to:
  /// **'Processing'**
  String get debug_loaders_labelProcessing;

  /// Label for quick loading
  ///
  /// In en, this message translates to:
  /// **'Quick loading'**
  String get debug_loaders_labelQuickLoading;

  /// Label for saving in progress
  ///
  /// In en, this message translates to:
  /// **'Saving in progress...'**
  String get debug_loaders_labelSaving;

  /// Label for synchronization
  ///
  /// In en, this message translates to:
  /// **'Synchronization'**
  String get debug_loaders_labelSync;

  /// Label for file upload
  ///
  /// In en, this message translates to:
  /// **'File upload'**
  String get debug_loaders_labelUpload;

  /// Section title for circular progress
  ///
  /// In en, this message translates to:
  /// **'CIRCULAR PROGRESS'**
  String get debug_loaders_sectionCircular;

  /// Section title for custom loaders
  ///
  /// In en, this message translates to:
  /// **'CUSTOM LOADERS'**
  String get debug_loaders_sectionCustom;

  /// Section title for inline loaders
  ///
  /// In en, this message translates to:
  /// **'INLINE LOADERS'**
  String get debug_loaders_sectionInline;

  /// Section title for linear progress
  ///
  /// In en, this message translates to:
  /// **'LINEAR PROGRESS'**
  String get debug_loaders_sectionLinear;

  /// Title for Loaders & Progress debug page
  ///
  /// In en, this message translates to:
  /// **'Loaders & Progress'**
  String get debug_loaders_title;

  /// Error message with placeholder
  ///
  /// In en, this message translates to:
  /// **'Error: {message}'**
  String debug_location_error(String message);

  /// Label for retry button
  ///
  /// In en, this message translates to:
  /// **'Retry'**
  String get debug_location_retry;

  /// Title for Location Status page
  ///
  /// In en, this message translates to:
  /// **'Location Status'**
  String get debug_location_title;

  /// Label for data section in log details
  ///
  /// In en, this message translates to:
  /// **'Data'**
  String get debug_logDetails_data;

  /// Label for error section in log details
  ///
  /// In en, this message translates to:
  /// **'Error'**
  String get debug_logDetails_error;

  /// Label for stack trace section in log details
  ///
  /// In en, this message translates to:
  /// **'Stack Trace'**
  String get debug_logDetails_stackTrace;

  /// Message shown when logs are copied
  ///
  /// In en, this message translates to:
  /// **'Logs copied to clipboard'**
  String get debug_logsCopied;

  /// No description provided for @debug_logs_count_summary.
  ///
  /// In en, this message translates to:
  /// **'{displayed} displayed / {total} total logs'**
  String debug_logs_count_summary(int displayed, int total);

  /// No description provided for @debug_logs_filter.
  ///
  /// In en, this message translates to:
  /// **'Filter'**
  String get debug_logs_filter;

  /// No description provided for @debug_logs_listSummary.
  ///
  /// In en, this message translates to:
  /// **'{displayed} shown / {total} total'**
  String debug_logs_listSummary(Object displayed, Object total);

  /// No description provided for @debug_logs_title.
  ///
  /// In en, this message translates to:
  /// **'System Logs'**
  String get debug_logs_title;

  /// Title of the map widget
  ///
  /// In en, this message translates to:
  /// **'Visual Map'**
  String get debug_mapTitle;

  /// Tooltip for menu button
  ///
  /// In en, this message translates to:
  /// **'Menu'**
  String get debug_menuTooltip;

  /// Label for database status menu item
  ///
  /// In en, this message translates to:
  /// **'Database Status'**
  String get debug_menu_databaseStatus;

  /// Subtitle for database status menu item
  ///
  /// In en, this message translates to:
  /// **'Inspect pending and synchronized data'**
  String get debug_menu_databaseSubtitle;

  /// Label for datetime menu item
  ///
  /// In en, this message translates to:
  /// **'Date & Time'**
  String get debug_menu_datetimeLabel;

  /// Subtitle for datetime menu item
  ///
  /// In en, this message translates to:
  /// **'Date and time pickers'**
  String get debug_menu_datetimeSubtitle;

  /// Label for display components menu item
  ///
  /// In en, this message translates to:
  /// **'Display Components'**
  String get debug_menu_displayLabel;

  /// Subtitle for display components menu item
  ///
  /// In en, this message translates to:
  /// **'Badges, avatars and empty states'**
  String get debug_menu_displaySubtitle;

  /// Label for inputs menu item
  ///
  /// In en, this message translates to:
  /// **'Input & File'**
  String get debug_menu_inputsLabel;

  /// Subtitle for inputs menu item
  ///
  /// In en, this message translates to:
  /// **'Text fields, password and attachments'**
  String get debug_menu_inputsSubtitle;

  /// Label for layout menu item
  ///
  /// In en, this message translates to:
  /// **'Layout & Actions'**
  String get debug_menu_layoutLabel;

  /// Subtitle for layout menu item
  ///
  /// In en, this message translates to:
  /// **'Buttons, cards, navigation and swipe'**
  String get debug_menu_layoutSubtitle;

  /// Label for loaders menu item
  ///
  /// In en, this message translates to:
  /// **'Loading'**
  String get debug_menu_loadersLabel;

  /// Subtitle for loaders menu item
  ///
  /// In en, this message translates to:
  /// **'Status and progress indicators'**
  String get debug_menu_loadersSubtitle;

  /// Label for location status menu item
  ///
  /// In en, this message translates to:
  /// **'Location Status'**
  String get debug_menu_locationStatus;

  /// Subtitle for location status menu item
  ///
  /// In en, this message translates to:
  /// **'View coordinates and GPS accuracy'**
  String get debug_menu_locationSubtitle;

  /// Label for log viewer menu item
  ///
  /// In en, this message translates to:
  /// **'Log Viewer'**
  String get debug_menu_logViewer;

  /// Subtitle for log viewer menu item
  ///
  /// In en, this message translates to:
  /// **'Show app debug logs'**
  String get debug_menu_logViewerSubtitle;

  /// Label for notifications debug menu item
  ///
  /// In en, this message translates to:
  /// **'Debug Notifications'**
  String get debug_menu_notifications;

  /// Subtitle for notifications debug menu item
  ///
  /// In en, this message translates to:
  /// **'Test immediate and scheduled notifications'**
  String get debug_menu_notificationsSubtitle;

  /// Label for selection menu item
  ///
  /// In en, this message translates to:
  /// **'Selection'**
  String get debug_menu_selectionLabel;

  /// Subtitle for selection menu item
  ///
  /// In en, this message translates to:
  /// **'Toggles, switches and dropdowns'**
  String get debug_menu_selectionSubtitle;

  /// Label for system bridge menu item
  ///
  /// In en, this message translates to:
  /// **'Debug System'**
  String get debug_menu_systemBridge;

  /// Subtitle for system bridge menu item
  ///
  /// In en, this message translates to:
  /// **'Integration bridge status with system'**
  String get debug_menu_systemBridgeSubtitle;

  /// Label for time travel menu item
  ///
  /// In en, this message translates to:
  /// **'Time Travel'**
  String get debug_menu_timeTravel;

  /// Subtitle for time travel menu item
  ///
  /// In en, this message translates to:
  /// **'Mock device date and time'**
  String get debug_menu_timeTravelSubtitle;

  /// Title for UI Catalog menu page
  ///
  /// In en, this message translates to:
  /// **'UI Catalog'**
  String get debug_menu_title;

  /// Label for UI catalog menu item
  ///
  /// In en, this message translates to:
  /// **'UI Catalog'**
  String get debug_menu_uiCatalog;

  /// Subtitle for UI catalog menu item
  ///
  /// In en, this message translates to:
  /// **'Explore user interface controls'**
  String get debug_menu_uiCatalogSubtitle;

  /// Label for worker status menu item
  ///
  /// In en, this message translates to:
  /// **'Worker Status'**
  String get debug_menu_workerStatus;

  /// Subtitle for worker status menu item
  ///
  /// In en, this message translates to:
  /// **'Show background workers status'**
  String get debug_menu_workerSubtitle;

  /// Body for test notification
  ///
  /// In en, this message translates to:
  /// **'This is a test notification'**
  String get debug_notification_body;

  /// Tooltip for cancel all button
  ///
  /// In en, this message translates to:
  /// **'Cancel All'**
  String get debug_notification_cancelAllTooltip;

  /// Section title for custom schedule
  ///
  /// In en, this message translates to:
  /// **'Custom Schedule'**
  String get debug_notification_customScheduleSection;

  /// Button to schedule custom notification
  ///
  /// In en, this message translates to:
  /// **'Schedule Custom'**
  String get debug_notification_custom_button;

  /// Label for date picker
  ///
  /// In en, this message translates to:
  /// **'Date'**
  String get debug_notification_date;

  /// Section title for diagnostics
  ///
  /// In en, this message translates to:
  /// **'Diagnostics'**
  String get debug_notification_diagnosticsSection;

  /// Message when no pending notifications
  ///
  /// In en, this message translates to:
  /// **'No pending notifications'**
  String get debug_notification_empty;

  /// Force action label
  ///
  /// In en, this message translates to:
  /// **'Force'**
  String get debug_notification_force;

  /// Section title for immediate notifications
  ///
  /// In en, this message translates to:
  /// **'Immediate Notifications Test'**
  String get debug_notification_immediateSection;

  /// Label for immediate notification with actions
  ///
  /// In en, this message translates to:
  /// **'Immediate with Actions'**
  String get debug_notification_immediateWithActions;

  /// Empty state for pending list
  ///
  /// In en, this message translates to:
  /// **'No pending notifications.'**
  String get debug_notification_no_pending;

  /// Error message for past date selection
  ///
  /// In en, this message translates to:
  /// **'The selected date/time is in the past'**
  String get debug_notification_pastDateError;

  /// Error when selecting past date
  ///
  /// In en, this message translates to:
  /// **'Selected date is in the past.'**
  String get debug_notification_past_date_error;

  /// Title for pending notifications list
  ///
  /// In en, this message translates to:
  /// **'Pending Notifications ({count})'**
  String debug_notification_pendingTitle(int count);

  /// Tooltip for pending notifications button
  ///
  /// In en, this message translates to:
  /// **'Pending Notifications'**
  String get debug_notification_pendingTooltip;

  /// Title for pending list
  ///
  /// In en, this message translates to:
  /// **'Pending Notifications'**
  String get debug_notification_pending_title;

  /// Label for exact alarm permission request
  ///
  /// In en, this message translates to:
  /// **'Request Exact Alarm Permission'**
  String get debug_notification_requestExactAlarm;

  /// Button label to schedule in 1 minute
  ///
  /// In en, this message translates to:
  /// **'Schedule in 1 Minute'**
  String get debug_notification_schedule1Min;

  /// Button label to schedule in 5 minutes
  ///
  /// In en, this message translates to:
  /// **'Schedule in 5 Minutes'**
  String get debug_notification_schedule5Min;

  /// Button label to schedule custom
  ///
  /// In en, this message translates to:
  /// **'Schedule Custom'**
  String get debug_notification_scheduleCustom;

  /// Button label 1m
  ///
  /// In en, this message translates to:
  /// **'In 1 minute'**
  String get debug_notification_schedule_1m;

  /// Button label 5s
  ///
  /// In en, this message translates to:
  /// **'In 5 seconds'**
  String get debug_notification_schedule_5s;

  /// Section title for scheduled notifications
  ///
  /// In en, this message translates to:
  /// **'Scheduled Notifications Test'**
  String get debug_notification_scheduledSection;

  /// Section title for shift reminders
  ///
  /// In en, this message translates to:
  /// **'Shift Reminders Test'**
  String get debug_notification_shiftSection;

  /// Button label for shift reminder test
  ///
  /// In en, this message translates to:
  /// **'Test Shift Reminder (Tomorrow 9:00)'**
  String get debug_notification_shiftTest;

  /// Button label to show notification now
  ///
  /// In en, this message translates to:
  /// **'Show Notification Now'**
  String get debug_notification_showNow;

  /// Label for time picker
  ///
  /// In en, this message translates to:
  /// **'Time'**
  String get debug_notification_time;

  /// Label for timezone detection
  ///
  /// In en, this message translates to:
  /// **'Timezone Detection'**
  String get debug_notification_timezoneDetection;

  /// Title for notifications debug page
  ///
  /// In en, this message translates to:
  /// **'Debug Notifications'**
  String get debug_notification_title;

  /// Toggle label for actions
  ///
  /// In en, this message translates to:
  /// **'With Actions'**
  String get debug_notification_withActions;

  /// Message shown when position is null
  ///
  /// In en, this message translates to:
  /// **'Position not yet available to display map.'**
  String get debug_positionUnavailable;

  /// Refresh all workers action
  ///
  /// In en, this message translates to:
  /// **'Refresh All'**
  String get debug_refreshAll;

  /// Tooltip for refresh button
  ///
  /// In en, this message translates to:
  /// **'Refresh'**
  String get debug_refreshTooltip;

  /// No description provided for @debug_runAction.
  ///
  /// In en, this message translates to:
  /// **'Run'**
  String get debug_runAction;

  /// Subtitle of active workers section
  ///
  /// In en, this message translates to:
  /// **'{count} scheduled workers'**
  String debug_scheduledWorkersSubtitle(int count);

  /// Header for available categories
  ///
  /// In en, this message translates to:
  /// **'Available categories'**
  String get debug_selection_headerCategories;

  /// Hint for category selector
  ///
  /// In en, this message translates to:
  /// **'Select a category'**
  String get debug_selection_hintCategory;

  /// Label for category selector
  ///
  /// In en, this message translates to:
  /// **'Category'**
  String get debug_selection_labelCategory;

  /// Label for push notifications toggle
  ///
  /// In en, this message translates to:
  /// **'Push Notifications'**
  String get debug_selection_labelNotifications;

  /// Option 1 label
  ///
  /// In en, this message translates to:
  /// **'Option 1'**
  String get debug_selection_option1;

  /// Option 2 label
  ///
  /// In en, this message translates to:
  /// **'Option 2'**
  String get debug_selection_option2;

  /// Option 3 label
  ///
  /// In en, this message translates to:
  /// **'Option 3'**
  String get debug_selection_option3;

  /// Reset action in sheet
  ///
  /// In en, this message translates to:
  /// **'Reset'**
  String get debug_selection_sheetReset;

  /// Title for category selection sheet
  ///
  /// In en, this message translates to:
  /// **'Select category'**
  String get debug_selection_sheetTitle;

  /// Subtitle for push notifications
  ///
  /// In en, this message translates to:
  /// **'Receive important updates'**
  String get debug_selection_subtitleNotifications;

  /// Title for Selection debug page
  ///
  /// In en, this message translates to:
  /// **'Selection'**
  String get debug_selection_title;

  /// Label for app settings button
  ///
  /// In en, this message translates to:
  /// **'App Settings'**
  String get debug_system_settings_app;

  /// Subtitle for app settings button
  ///
  /// In en, this message translates to:
  /// **'Open app settings'**
  String get debug_system_settings_appSubtitle;

  /// Subtitle for app settings button (iOS fallback)
  ///
  /// In en, this message translates to:
  /// **'Open app settings (iOS fallback)'**
  String get debug_system_settings_appSubtitleIos;

  /// Subtitle for system apps settings button
  ///
  /// In en, this message translates to:
  /// **'Open system application settings'**
  String get debug_system_settings_appSubtitleSystem;

  /// Label for datetime settings button
  ///
  /// In en, this message translates to:
  /// **'Date/Time'**
  String get debug_system_settings_datetime;

  /// Subtitle for datetime settings button
  ///
  /// In en, this message translates to:
  /// **'Open date and time settings'**
  String get debug_system_settings_datetimeSubtitle;

  /// Label for location settings button
  ///
  /// In en, this message translates to:
  /// **'Location'**
  String get debug_system_settings_location;

  /// Subtitle for location settings button
  ///
  /// In en, this message translates to:
  /// **'Open system GPS settings'**
  String get debug_system_settings_locationSubtitle;

  /// Label for network settings button
  ///
  /// In en, this message translates to:
  /// **'Network'**
  String get debug_system_settings_network;

  /// Subtitle for network settings button
  ///
  /// In en, this message translates to:
  /// **'Open Wi-Fi/Network settings'**
  String get debug_system_settings_networkSubtitle;

  /// Title for System Debug page
  ///
  /// In en, this message translates to:
  /// **'Debug System'**
  String get debug_system_title;

  /// Title for the debug feature
  ///
  /// In en, this message translates to:
  /// **'Debug'**
  String get debug_title;

  /// No description provided for @debug_workerLabel.
  ///
  /// In en, this message translates to:
  /// **'Worker: '**
  String get debug_workerLabel;

  /// Log count
  ///
  /// In en, this message translates to:
  /// **'{count} logs'**
  String debug_workerLogsCount(int count);

  /// No description provided for @debug_workerLogsEmptyMessage.
  ///
  /// In en, this message translates to:
  /// **'Try changing filters or refreshing'**
  String get debug_workerLogsEmptyMessage;

  /// No description provided for @debug_workerLogsEmptyTitle.
  ///
  /// In en, this message translates to:
  /// **'No logs found'**
  String get debug_workerLogsEmptyTitle;

  /// Title for worker logs menu sheet
  ///
  /// In en, this message translates to:
  /// **'Log Options'**
  String get debug_workerLogsMenuTitle;

  /// Title for worker logs page
  ///
  /// In en, this message translates to:
  /// **'Worker Logs'**
  String get debug_workerLogsTitle;

  /// No description provided for @debug_workerLogsTitleDynamic.
  ///
  /// In en, this message translates to:
  /// **'Worker Logs: {workerKey}'**
  String debug_workerLogsTitleDynamic(Object workerKey);

  /// Title for worker menu sheet
  ///
  /// In en, this message translates to:
  /// **'Worker Menu'**
  String get debug_workerMenuTitle;

  /// Title of the worker position marker
  ///
  /// In en, this message translates to:
  /// **'Worker Position'**
  String get debug_workerPosition;

  /// Title of the worker status page
  ///
  /// In en, this message translates to:
  /// **'Worker Status'**
  String get debug_workerStatusTitle;

  /// Error message for authorization
  ///
  /// In en, this message translates to:
  /// **'Authorization failed: {error}'**
  String desktopAuthorization_error(String error);

  /// Success message for authorization
  ///
  /// In en, this message translates to:
  /// **'Authorization successful'**
  String get desktopAuthorization_success;

  /// Logging in status message
  ///
  /// In en, this message translates to:
  /// **'Logging in...'**
  String get desktopLogin_loggingIn;

  /// Instruction for scanning QR code
  ///
  /// In en, this message translates to:
  /// **'Scan the QR code shown on your desktop'**
  String get desktopLogin_scanInstruction;

  /// Title for desktop login page
  ///
  /// In en, this message translates to:
  /// **'Desktop Login'**
  String get desktopLogin_title;

  /// No description provided for @errorMessage.
  ///
  /// In en, this message translates to:
  /// **'Error: {message}'**
  String errorMessage(String message);

  /// Title for the error feature
  ///
  /// In en, this message translates to:
  /// **'Error'**
  String get error_title;

  /// No description provided for @instructionsTitle.
  ///
  /// In en, this message translates to:
  /// **'Instructions:'**
  String get instructionsTitle;

  /// No description provided for @invalidSystemTimeMessage.
  ///
  /// In en, this message translates to:
  /// **'The device date/time is not synchronized. Enable automatic synchronization from network or Internet and try again.'**
  String get invalidSystemTimeMessage;

  /// No description provided for @invalidSystemTimeSubtitle.
  ///
  /// In en, this message translates to:
  /// **'Sync Automatic Date and Time'**
  String get invalidSystemTimeSubtitle;

  /// No description provided for @invalidSystemTimeTips.
  ///
  /// In en, this message translates to:
  /// **'  •  Set automatic date and time.\n  •  Verify correct time zone.\n  •  Restart device if the problem persists.'**
  String get invalidSystemTimeTips;

  /// No description provided for @invalidSystemTimeTitle.
  ///
  /// In en, this message translates to:
  /// **'Invalid System Time'**
  String get invalidSystemTimeTitle;

  /// No description provided for @locationDisabledMessage.
  ///
  /// In en, this message translates to:
  /// **'To continue, location is required. Enable GPS and grant location permissions to the app.'**
  String get locationDisabledMessage;

  /// No description provided for @locationDisabledSubtitle.
  ///
  /// In en, this message translates to:
  /// **'Allow Location Access'**
  String get locationDisabledSubtitle;

  /// No description provided for @locationDisabledTips.
  ///
  /// In en, this message translates to:
  /// **'  •  Enable GPS (high accuracy if available).\n  •  Grant location permission to the app.\n  •  Ensure Google services are up to date.'**
  String get locationDisabledTips;

  /// No description provided for @locationDisabledTitle.
  ///
  /// In en, this message translates to:
  /// **'Location Disabled'**
  String get locationDisabledTitle;

  /// No description provided for @locationPermissionDeniedMessageAndroid.
  ///
  /// In en, this message translates to:
  /// **'Location services are active, but the app does not have the necessary permissions. Grant location access from system settings to enable tracking.'**
  String get locationPermissionDeniedMessageAndroid;

  /// No description provided for @locationPermissionDeniedMessageIos.
  ///
  /// In en, this message translates to:
  /// **'Location services are active, but the app does not have the necessary permissions. Grant \"While Using the App\" from system settings to enable tracking.'**
  String get locationPermissionDeniedMessageIos;

  /// No description provided for @locationPermissionDeniedSubtitleAndroid.
  ///
  /// In en, this message translates to:
  /// **'Allow location permissions'**
  String get locationPermissionDeniedSubtitleAndroid;

  /// No description provided for @locationPermissionDeniedSubtitleIos.
  ///
  /// In en, this message translates to:
  /// **'Allow location permissions to continue'**
  String get locationPermissionDeniedSubtitleIos;

  /// No description provided for @locationPermissionDeniedTipsAndroid.
  ///
  /// In en, this message translates to:
  /// **'  •  Grant location access in Android settings.\n  •  Set high precision or use Google location services.\n  •  Check for battery saving restrictions on the app.'**
  String get locationPermissionDeniedTipsAndroid;

  /// No description provided for @locationPermissionDeniedTipsIos.
  ///
  /// In en, this message translates to:
  /// **'  •  Grant location access in iOS settings.\n  •  Ensure location services are enabled for the app.\n  •  Check for battery saving or privacy restrictions.'**
  String get locationPermissionDeniedTipsIos;

  /// No description provided for @locationPermissionDeniedTitle.
  ///
  /// In en, this message translates to:
  /// **'Location Permission Denied'**
  String get locationPermissionDeniedTitle;

  /// No description provided for @noConnectionMessage.
  ///
  /// In en, this message translates to:
  /// **'It seems that the device is not connected to the Internet.\nCheck Wi-Fi/Mobile Data and try again.'**
  String get noConnectionMessage;

  /// No description provided for @noConnectionSubtitle.
  ///
  /// In en, this message translates to:
  /// **'Check Network or Airplane Mode'**
  String get noConnectionSubtitle;

  /// No description provided for @noConnectionTips.
  ///
  /// In en, this message translates to:
  /// **'  •  Disable/enable Wi-Fi or mobile data.\n  •  Turn off airplane mode.\n  •  Restart the router or use another network.'**
  String get noConnectionTips;

  /// No description provided for @noConnectionTitle.
  ///
  /// In en, this message translates to:
  /// **'No Connection'**
  String get noConnectionTitle;

  /// No description provided for @offlineTimesheet.
  ///
  /// In en, this message translates to:
  /// **'Offline Timesheet'**
  String get offlineTimesheet;

  /// No description provided for @openDateTimeSettings.
  ///
  /// In en, this message translates to:
  /// **'Open Date/Time Settings'**
  String get openDateTimeSettings;

  /// No description provided for @openGpsSettings.
  ///
  /// In en, this message translates to:
  /// **'Open GPS Settings'**
  String get openGpsSettings;

  /// No description provided for @openNetworkSettings.
  ///
  /// In en, this message translates to:
  /// **'Open Network Settings'**
  String get openNetworkSettings;

  /// Stamp button customization option
  ///
  /// In en, this message translates to:
  /// **'Stamp Button'**
  String get profile_buttons_stamp;

  /// Subtitle for stamp button customization
  ///
  /// In en, this message translates to:
  /// **'Customize the stamp button appearance'**
  String get profile_buttons_stamp_sub;

  /// Title for action buttons page
  ///
  /// In en, this message translates to:
  /// **'Action Buttons'**
  String get profile_buttons_title;

  /// Action buttons customization option
  ///
  /// In en, this message translates to:
  /// **'Action Buttons'**
  String get profile_customizations_buttons;

  /// Subtitle for action buttons customization
  ///
  /// In en, this message translates to:
  /// **'Modify button style and interaction'**
  String get profile_customizations_buttons_sub;

  /// Language customization option
  ///
  /// In en, this message translates to:
  /// **'Language'**
  String get profile_customizations_language;

  /// Navigation bar customization option
  ///
  /// In en, this message translates to:
  /// **'Navigation Bar'**
  String get profile_customizations_navbar;

  /// Subtitle for navigation bar customization
  ///
  /// In en, this message translates to:
  /// **'Customize the navigation bar appearance'**
  String get profile_customizations_navbar_sub;

  /// Theme customization option
  ///
  /// In en, this message translates to:
  /// **'Theme'**
  String get profile_customizations_theme;

  /// Subtitle for theme customization
  ///
  /// In en, this message translates to:
  /// **'Choose between light, dark, or system theme'**
  String get profile_customizations_theme_sub;

  /// Title for customizations page
  ///
  /// In en, this message translates to:
  /// **'Customizations'**
  String get profile_customizations_title;

  /// Fallback text for email
  ///
  /// In en, this message translates to:
  /// **'email@example.com'**
  String get profile_email_fallback;

  /// English language option
  ///
  /// In en, this message translates to:
  /// **'English'**
  String get profile_language_en;

  /// Italian language option
  ///
  /// In en, this message translates to:
  /// **'Italian'**
  String get profile_language_it;

  /// Cancel button for logout dialog
  ///
  /// In en, this message translates to:
  /// **'Cancel'**
  String get profile_logout_dialog_cancel;

  /// Confirm button for logout dialog
  ///
  /// In en, this message translates to:
  /// **'Logout'**
  String get profile_logout_dialog_confirm;

  /// Message for logout confirmation dialog
  ///
  /// In en, this message translates to:
  /// **'Are you sure you want to log out?'**
  String get profile_logout_dialog_message;

  /// Title for logout confirmation dialog
  ///
  /// In en, this message translates to:
  /// **'Confirm Logout'**
  String get profile_logout_dialog_title;

  /// Additional warning message if timestamp is active
  ///
  /// In en, this message translates to:
  /// **'Warning: you have an active timestamp. Proceeding with logout will stop the timestamp.'**
  String get profile_logout_dialog_warning_active_timestamp;

  /// Menu item for customizations
  ///
  /// In en, this message translates to:
  /// **'Customizations'**
  String get profile_menu_customizations;

  /// Subtitle for customizations menu item
  ///
  /// In en, this message translates to:
  /// **'Customize your experience'**
  String get profile_menu_customizations_sub;

  /// Menu item for logout
  ///
  /// In en, this message translates to:
  /// **'Logout'**
  String get profile_menu_logout;

  /// Subtitle for logout menu item
  ///
  /// In en, this message translates to:
  /// **'Disconnect your account'**
  String get profile_menu_logout_sub;

  /// Menu item for notifications
  ///
  /// In en, this message translates to:
  /// **'Notifications'**
  String get profile_menu_notifications;

  /// Subtitle for notifications menu item
  ///
  /// In en, this message translates to:
  /// **'Customize your notifications'**
  String get profile_menu_notifications_sub;

  /// Menu item for payslips
  ///
  /// In en, this message translates to:
  /// **'Payslips'**
  String get profile_menu_payslips;

  /// Subtitle for payslips menu item
  ///
  /// In en, this message translates to:
  /// **'View your payslips'**
  String get profile_menu_payslips_sub;

  /// Menu item for permissions
  ///
  /// In en, this message translates to:
  /// **'Permissions'**
  String get profile_menu_permissions;

  /// Subtitle for permissions menu item
  ///
  /// In en, this message translates to:
  /// **'Manage your requests'**
  String get profile_menu_permissions_sub;

  /// Menu item for support
  ///
  /// In en, this message translates to:
  /// **'Support'**
  String get profile_menu_support;

  /// Subtitle for support menu item
  ///
  /// In en, this message translates to:
  /// **'Get help and assistance'**
  String get profile_menu_support_sub;

  /// Description for navigation bar settings
  ///
  /// In en, this message translates to:
  /// **'Customize the appearance of the main navigation bar. Choose the style you find most comfortable and intuitive.'**
  String get profile_navbar_description;

  /// Error message when loading navbar style fails
  ///
  /// In en, this message translates to:
  /// **'Error loading style'**
  String get profile_navbar_error;

  /// Home label for navbar preview
  ///
  /// In en, this message translates to:
  /// **'Home'**
  String get profile_navbar_preview_home;

  /// Profile label for navbar preview
  ///
  /// In en, this message translates to:
  /// **'Profile'**
  String get profile_navbar_preview_profile;

  /// Label for attached navbar style
  ///
  /// In en, this message translates to:
  /// **'Attached'**
  String get profile_navbar_style_attached;

  /// Label for dot navbar style
  ///
  /// In en, this message translates to:
  /// **'Dot'**
  String get profile_navbar_style_dot;

  /// Label for rounded navbar style
  ///
  /// In en, this message translates to:
  /// **'Rounded'**
  String get profile_navbar_style_rounded;

  /// Label for standard navbar style
  ///
  /// In en, this message translates to:
  /// **'Standard'**
  String get profile_navbar_style_standard;

  /// Title for navigation bar settings page
  ///
  /// In en, this message translates to:
  /// **'Navigation Bar'**
  String get profile_navbar_title;

  /// Toggle to enable notifications
  ///
  /// In en, this message translates to:
  /// **'Enable Notifications'**
  String get profile_notifications_enable;

  /// Subtitle for enable notifications toggle
  ///
  /// In en, this message translates to:
  /// **'Receive push and local notifications'**
  String get profile_notifications_enable_sub;

  /// Generic error message with parameter
  ///
  /// In en, this message translates to:
  /// **'Error: {message}'**
  String profile_notifications_error(String message);

  /// Toggle for shift reminders
  ///
  /// In en, this message translates to:
  /// **'Work Shifts'**
  String get profile_notifications_shifts;

  /// Subtitle for shift reminders toggle
  ///
  /// In en, this message translates to:
  /// **'Reminders for shift start and end'**
  String get profile_notifications_shifts_sub;

  /// Toggle for notification sounds
  ///
  /// In en, this message translates to:
  /// **'Sounds'**
  String get profile_notifications_sound;

  /// Subtitle for notification sounds toggle
  ///
  /// In en, this message translates to:
  /// **'Play sounds on receipt'**
  String get profile_notifications_sound_sub;

  /// Title for notification settings page
  ///
  /// In en, this message translates to:
  /// **'Notifications'**
  String get profile_notifications_title;

  /// Toggle for notification vibration
  ///
  /// In en, this message translates to:
  /// **'Vibration'**
  String get profile_notifications_vibration;

  /// Subtitle for notification vibration toggle
  ///
  /// In en, this message translates to:
  /// **'Vibrate on receipt'**
  String get profile_notifications_vibration_sub;

  /// Title for stamp button settings page
  ///
  /// In en, this message translates to:
  /// **'Stamp Button'**
  String get profile_stamp_button_title;

  /// Label for button interaction setting
  ///
  /// In en, this message translates to:
  /// **'Button Interaction'**
  String get profile_stamp_interaction;

  /// Subtitle for button interaction setting
  ///
  /// In en, this message translates to:
  /// **'Choose your preferred interaction type'**
  String get profile_stamp_interaction_sub;

  /// Theme and colors section title
  ///
  /// In en, this message translates to:
  /// **'Theme & Colors'**
  String get profile_theme_colors;

  /// Subtitle for theme and colors section
  ///
  /// In en, this message translates to:
  /// **'Light, dark, or automatic mode'**
  String get profile_theme_colors_sub;

  /// Effects customization section title
  ///
  /// In en, this message translates to:
  /// **'Effects Customization'**
  String get profile_theme_customization;

  /// Subtitle for effects customization section
  ///
  /// In en, this message translates to:
  /// **'Modify intensity and styles of effects'**
  String get profile_theme_customization_sub;

  /// Dark theme option
  ///
  /// In en, this message translates to:
  /// **'Dark'**
  String get profile_theme_dark;

  /// Visual effects section title
  ///
  /// In en, this message translates to:
  /// **'Visual Effects'**
  String get profile_theme_effects;

  /// Subtitle for visual effects section
  ///
  /// In en, this message translates to:
  /// **'Visual style of cards and components'**
  String get profile_theme_effects_sub;

  /// Font customization option
  ///
  /// In en, this message translates to:
  /// **'Font'**
  String get profile_theme_font;

  /// Subtitle for font customization
  ///
  /// In en, this message translates to:
  /// **'Choose the app\'s typography'**
  String get profile_theme_font_sub;

  /// Light theme option
  ///
  /// In en, this message translates to:
  /// **'Light'**
  String get profile_theme_light;

  /// System theme option
  ///
  /// In en, this message translates to:
  /// **'System Default'**
  String get profile_theme_system;

  /// Subtitle for system theme option
  ///
  /// In en, this message translates to:
  /// **'Automatically changes with device'**
  String get profile_theme_system_sub;

  /// Title for theme settings page
  ///
  /// In en, this message translates to:
  /// **'Theme & Style'**
  String get profile_theme_title;

  /// Fallback text for user name
  ///
  /// In en, this message translates to:
  /// **'User Name'**
  String get profile_userName_fallback;

  /// No description provided for @retry.
  ///
  /// In en, this message translates to:
  /// **'Retry'**
  String get retry;

  /// No description provided for @serverUnreachableMessage.
  ///
  /// In en, this message translates to:
  /// **'Could not reach the server. This could be a network issue, DNS block, or temporary service disruption.'**
  String get serverUnreachableMessage;

  /// No description provided for @serverUnreachableSubtitle.
  ///
  /// In en, this message translates to:
  /// **'Check Internet Connection or DNS'**
  String get serverUnreachableSubtitle;

  /// No description provided for @serverUnreachableTips.
  ///
  /// In en, this message translates to:
  /// **'  •  If using VPN or proxy, try disabling them.\n  •  Try switching networks or using a hotspot.'**
  String get serverUnreachableTips;

  /// No description provided for @serverUnreachableTitle.
  ///
  /// In en, this message translates to:
  /// **'Server Unreachable'**
  String get serverUnreachableTitle;

  /// No description provided for @support_categoryBug.
  ///
  /// In en, this message translates to:
  /// **'Bug'**
  String get support_categoryBug;

  /// No description provided for @support_categoryOther.
  ///
  /// In en, this message translates to:
  /// **'Other'**
  String get support_categoryOther;

  /// No description provided for @support_categorySuggestion.
  ///
  /// In en, this message translates to:
  /// **'Suggestion'**
  String get support_categorySuggestion;

  /// No description provided for @support_categoryTimestamp.
  ///
  /// In en, this message translates to:
  /// **'Timestamp Problem'**
  String get support_categoryTimestamp;

  /// No description provided for @support_detailCategory.
  ///
  /// In en, this message translates to:
  /// **'Category'**
  String get support_detailCategory;

  /// No description provided for @support_detailDate.
  ///
  /// In en, this message translates to:
  /// **'Date'**
  String get support_detailDate;

  /// No description provided for @support_detailDescription.
  ///
  /// In en, this message translates to:
  /// **'Description'**
  String get support_detailDescription;

  /// No description provided for @support_detailDeviceInfo.
  ///
  /// In en, this message translates to:
  /// **'Device Info'**
  String get support_detailDeviceInfo;

  /// No description provided for @support_detailStatus.
  ///
  /// In en, this message translates to:
  /// **'Status'**
  String get support_detailStatus;

  /// No description provided for @support_detailTitle.
  ///
  /// In en, this message translates to:
  /// **'Issue Details'**
  String get support_detailTitle;

  /// No description provided for @support_detailUser.
  ///
  /// In en, this message translates to:
  /// **'User'**
  String get support_detailUser;

  /// No description provided for @support_detailUserFallback.
  ///
  /// In en, this message translates to:
  /// **'User #{userId}'**
  String support_detailUserFallback(int userId);

  /// No description provided for @support_deviceAppVersion.
  ///
  /// In en, this message translates to:
  /// **'App Version'**
  String get support_deviceAppVersion;

  /// No description provided for @support_deviceBuildNumber.
  ///
  /// In en, this message translates to:
  /// **'Build Number'**
  String get support_deviceBuildNumber;

  /// No description provided for @support_deviceManufacturer.
  ///
  /// In en, this message translates to:
  /// **'Manufacturer'**
  String get support_deviceManufacturer;

  /// No description provided for @support_deviceModel.
  ///
  /// In en, this message translates to:
  /// **'Model'**
  String get support_deviceModel;

  /// No description provided for @support_devicePlatform.
  ///
  /// In en, this message translates to:
  /// **'Platform'**
  String get support_devicePlatform;

  /// No description provided for @support_deviceSdk.
  ///
  /// In en, this message translates to:
  /// **'SDK'**
  String get support_deviceSdk;

  /// No description provided for @support_deviceVersion.
  ///
  /// In en, this message translates to:
  /// **'Version'**
  String get support_deviceVersion;

  /// No description provided for @support_filterByCategory.
  ///
  /// In en, this message translates to:
  /// **'Filter by category'**
  String get support_filterByCategory;

  /// No description provided for @support_filterByStatus.
  ///
  /// In en, this message translates to:
  /// **'Filter by status'**
  String get support_filterByStatus;

  /// No description provided for @support_issuesEmpty.
  ///
  /// In en, this message translates to:
  /// **'No issues reported yet'**
  String get support_issuesEmpty;

  /// No description provided for @support_issuesNewTooltip.
  ///
  /// In en, this message translates to:
  /// **'New Issue'**
  String get support_issuesNewTooltip;

  /// No description provided for @support_issuesTitle.
  ///
  /// In en, this message translates to:
  /// **'Issues'**
  String get support_issuesTitle;

  /// No description provided for @support_issuesTitleManage.
  ///
  /// In en, this message translates to:
  /// **'Manage Issues'**
  String get support_issuesTitleManage;

  /// No description provided for @support_issuesTitleMy.
  ///
  /// In en, this message translates to:
  /// **'My Issues'**
  String get support_issuesTitleMy;

  /// No description provided for @support_menuManageIssues.
  ///
  /// In en, this message translates to:
  /// **'Manage Issues'**
  String get support_menuManageIssues;

  /// No description provided for @support_menuManageIssuesSub.
  ///
  /// In en, this message translates to:
  /// **'All reported issues'**
  String get support_menuManageIssuesSub;

  /// No description provided for @support_menuMyIssues.
  ///
  /// In en, this message translates to:
  /// **'My Issues'**
  String get support_menuMyIssues;

  /// No description provided for @support_menuMyIssuesSub.
  ///
  /// In en, this message translates to:
  /// **'Your submitted issues'**
  String get support_menuMyIssuesSub;

  /// No description provided for @support_menuTitle.
  ///
  /// In en, this message translates to:
  /// **'Support'**
  String get support_menuTitle;

  /// No description provided for @support_reportCategoryLabel.
  ///
  /// In en, this message translates to:
  /// **'Category'**
  String get support_reportCategoryLabel;

  /// No description provided for @support_reportDescriptionHint.
  ///
  /// In en, this message translates to:
  /// **'Describe the issue in detail...'**
  String get support_reportDescriptionHint;

  /// No description provided for @support_reportDescriptionLabel.
  ///
  /// In en, this message translates to:
  /// **'Description'**
  String get support_reportDescriptionLabel;

  /// No description provided for @support_reportSubmit.
  ///
  /// In en, this message translates to:
  /// **'Submit Report'**
  String get support_reportSubmit;

  /// No description provided for @support_reportSubmitting.
  ///
  /// In en, this message translates to:
  /// **'Submitting...'**
  String get support_reportSubmitting;

  /// No description provided for @support_reportSuccessMessage.
  ///
  /// In en, this message translates to:
  /// **'Thank you! Your report has been submitted. Our team will review it shortly.'**
  String get support_reportSuccessMessage;

  /// No description provided for @support_reportSuccessTitle.
  ///
  /// In en, this message translates to:
  /// **'Report Sent'**
  String get support_reportSuccessTitle;

  /// No description provided for @support_reportTitle.
  ///
  /// In en, this message translates to:
  /// **'Report Issue'**
  String get support_reportTitle;

  /// No description provided for @support_reportTitleHint.
  ///
  /// In en, this message translates to:
  /// **'Brief description of the issue'**
  String get support_reportTitleHint;

  /// No description provided for @support_reportTitleLabel.
  ///
  /// In en, this message translates to:
  /// **'Title'**
  String get support_reportTitleLabel;

  /// No description provided for @support_searchPlaceholder.
  ///
  /// In en, this message translates to:
  /// **'Search issues...'**
  String get support_searchPlaceholder;

  /// No description provided for @support_sortNewest.
  ///
  /// In en, this message translates to:
  /// **'Newest'**
  String get support_sortNewest;

  /// No description provided for @support_sortOldest.
  ///
  /// In en, this message translates to:
  /// **'Oldest'**
  String get support_sortOldest;

  /// No description provided for @support_statusClosed.
  ///
  /// In en, this message translates to:
  /// **'Closed'**
  String get support_statusClosed;

  /// No description provided for @support_statusInProgress.
  ///
  /// In en, this message translates to:
  /// **'In Progress'**
  String get support_statusInProgress;

  /// No description provided for @support_statusOpen.
  ///
  /// In en, this message translates to:
  /// **'Open'**
  String get support_statusOpen;

  /// No description provided for @support_statusResolved.
  ///
  /// In en, this message translates to:
  /// **'Resolved'**
  String get support_statusResolved;

  /// No description provided for @support_viewDetails.
  ///
  /// In en, this message translates to:
  /// **'View details'**
  String get support_viewDetails;

  /// Title for the system health feature
  ///
  /// In en, this message translates to:
  /// **'System Health'**
  String get systemHealth_title;
}

class _AppLocalizationsDelegate
    extends LocalizationsDelegate<AppLocalizations> {
  const _AppLocalizationsDelegate();

  @override
  Future<AppLocalizations> load(Locale locale) {
    return SynchronousFuture<AppLocalizations>(lookupAppLocalizations(locale));
  }

  @override
  bool isSupported(Locale locale) =>
      <String>['en', 'it'].contains(locale.languageCode);

  @override
  bool shouldReload(_AppLocalizationsDelegate old) => false;
}

AppLocalizations lookupAppLocalizations(Locale locale) {
  // Lookup logic when only language code is specified.
  switch (locale.languageCode) {
    case 'en':
      return AppLocalizationsEn();
    case 'it':
      return AppLocalizationsIt();
  }

  throw FlutterError(
      'AppLocalizations.delegate failed to load unsupported locale "$locale". This is likely '
      'an issue with the localizations generation tool. Please file an issue '
      'on GitHub with a reproducible sample app and the gen-l10n configuration '
      'that was used.');
}
