import Flutter
import UIKit
import UniformTypeIdentifiers

public class FilePickerPlugin: NSObject, FlutterPlugin, UIDocumentPickerDelegate {
  var result: FlutterResult?
  var withData = false

  public static func register(with registrar: FlutterPluginRegistrar) {
    let channel = FlutterMethodChannel(
      name: "file_picker_bridge",
      binaryMessenger: registrar.messenger())
    let instance = FilePickerPlugin()
    registrar.addMethodCallDelegate(instance, channel: channel)
  }

  public func handle(_ call: FlutterMethodCall, result: @escaping FlutterResult) {
    guard call.method == "pickFiles" else {
      result(FlutterMethodNotImplemented)
      return
    }
    self.result = result
    let args = call.arguments as? [String: Any] ?? [:]
    let allowMultiple = (args["allowMultiple"] as? Bool) == true
    let allowed = (args["allowedExtensions"] as? [String]) ?? []
    self.withData = (args["withData"] as? Bool) == true

    // Mappa estensioni in UTType, se fornite
    let types: [UTType] =
      allowed
      .map { $0.lowercased().replacingOccurrences(of: ".", with: "") }
      .compactMap { UTType(filenameExtension: $0) }
    let docTypes = types.isEmpty ? [UTType.item] : types

    let picker = UIDocumentPickerViewController(forOpeningContentTypes: docTypes, asCopy: false)
    picker.delegate = self
    picker.allowsMultipleSelection = allowMultiple
    picker.modalPresentationStyle = .formSheet

    DispatchQueue.main.async {
      guard let vc = self.topViewController() else {
        self.result?(FlutterError(code: "NO_VC", message: "No rootViewController", details: nil))
        self.result = nil
        return
      }
      vc.present(picker, animated: true)
    }
  }

  // Aggiungi dentro FilePickerPlugin
  private func topViewController(
    base: UIViewController? = UIApplication.shared.connectedScenes
      .compactMap { $0 as? UIWindowScene }
      .flatMap { $0.windows }
      .first(where: { $0.isKeyWindow })?.rootViewController
  ) -> UIViewController? {
    if let nav = base as? UINavigationController {
      return topViewController(base: nav.visibleViewController)
    }
    if let tab = base as? UITabBarController {
      return topViewController(base: tab.selectedViewController)
    }
    if let presented = base?.presentedViewController { return topViewController(base: presented) }
    return base
  }

  public func documentPickerWasCancelled(_ controller: UIDocumentPickerViewController) {
    self.result?([])
    self.result = nil
  }

  public func documentPicker(
    _ controller: UIDocumentPickerViewController,
    didPickDocumentsAt urls: [URL]
  ) {
    let out: [[String: Any]] = urls.map { url in
      var size: Int = 0
      var data: Data? = nil
      if let v = try? url.resourceValues(forKeys: [.fileSizeKey]), let s = v.fileSize { size = s }
      if withData, let d = try? Data(contentsOf: url) { data = d }

      return [
        "name": url.lastPathComponent,
        "size": size,
        "path": url.absoluteString,
        "mime": UTType(filenameExtension: url.pathExtension)?.identifier as Any,
        "bytes": data as Any,
      ]
    }
    self.result?(out)
    self.result = nil
  }
}
