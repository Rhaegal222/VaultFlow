import Flutter
import UIKit

public class SystemBridgePlugin: NSObject, FlutterPlugin {

  public static func register(with registrar: FlutterPluginRegistrar) {
    let channel = FlutterMethodChannel(
      name: "system_bridge",
      binaryMessenger: registrar.messenger())
    let instance = SystemBridgePlugin()
    registrar.addMethodCallDelegate(instance, channel: channel)
  }

  public func handle(_ call: FlutterMethodCall, result: @escaping FlutterResult) {
    switch call.method {
    case "openAppSettings", "openLocationSettings":
      if let url = URL(string: UIApplication.openSettingsURLString),
        UIApplication.shared.canOpenURL(url)
      {
        UIApplication.shared.open(url, options: [:], completionHandler: nil)
        result(true)
      } else {
        result(false)
      }
    case "openNetworkSettings", "openDateTimeSettings":
      result(false)  // non supportato su iOS
    default:
      result(FlutterMethodNotImplemented)
    }
  }
}
