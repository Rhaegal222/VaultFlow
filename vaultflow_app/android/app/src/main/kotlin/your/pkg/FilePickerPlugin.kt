// android/app/src/main/kotlin/it/kernel/kmsmobile/FilePickerPlugin.kt
package it.kernel.kmsmobile

import android.app.Activity
import android.content.Intent
import android.database.Cursor
import android.net.Uri
import android.os.Build
import android.provider.OpenableColumns
import android.webkit.MimeTypeMap
import io.flutter.embedding.engine.plugins.FlutterPlugin
import io.flutter.embedding.engine.plugins.activity.ActivityAware
import io.flutter.embedding.engine.plugins.activity.ActivityPluginBinding
import io.flutter.plugin.common.MethodCall
import io.flutter.plugin.common.MethodChannel
import io.flutter.plugin.common.PluginRegistry

class FilePickerPlugin :
    FlutterPlugin,
    MethodChannel.MethodCallHandler,
    ActivityAware,
    PluginRegistry.ActivityResultListener {

  companion object {
    private const val CHANNEL = "file_picker_bridge"
    private const val REQ_CODE_PICK = 0xFC10
  }

  private var channel: MethodChannel? = null
  private var activity: Activity? = null
  private var binding: ActivityPluginBinding? = null
  private var pendingResult: MethodChannel.Result? = null
  private var isProcessing = false

  // FlutterPlugin
  override fun onAttachedToEngine(binding: FlutterPlugin.FlutterPluginBinding) {
    channel = MethodChannel(binding.binaryMessenger, CHANNEL)
    channel?.setMethodCallHandler(this)
    android.util.Log.d("FilePickerPlugin", "✅ Plugin attached to engine, channel=$CHANNEL")
  }

  override fun onDetachedFromEngine(binding: FlutterPlugin.FlutterPluginBinding) {
    channel?.setMethodCallHandler(null)
    channel = null
  }

  // ActivityAware
  override fun onAttachedToActivity(binding: ActivityPluginBinding) {
    this.activity = binding.activity
    this.binding = binding
    binding.addActivityResultListener(this)
    android.util.Log.d("FilePickerPlugin", "✅ Plugin attached to activity")
  }

  override fun onDetachedFromActivityForConfigChanges() {
    activity = null
  }

  override fun onReattachedToActivityForConfigChanges(binding: ActivityPluginBinding) {
    onAttachedToActivity(binding)
  }

  override fun onDetachedFromActivity() {
    binding?.removeActivityResultListener(this)
    activity = null
    binding = null
  }

  // MethodCallHandler
  override fun onMethodCall(call: MethodCall, result: MethodChannel.Result) {
    when (call.method) {
      "pickFiles" -> pickFiles(call, result)
      else -> result.notImplemented()
    }
  }

  private fun pickFiles(call: MethodCall, result: MethodChannel.Result) {
    android.util.Log.d("FilePickerPlugin", "📁 pickFiles ricevuto dal Dart")

    if (isProcessing) {
      android.util.Log.w("FilePickerPlugin", "⚠️ Operazione già in corso")
      result.error("IN_PROGRESS", "Pick operation already in progress", null)
      return
    }

    if (activity == null) {
      android.util.Log.e("FilePickerPlugin", "❌ Activity è null")
      result.error("NO_ACTIVITY", "Activity is null", null)
      return
    }

    val allowMultiple = call.argument<Boolean>("allowMultiple") ?: false
    val allowedExtensions = call.argument<List<String>>("allowedExtensions") ?: emptyList()
    val withData = call.argument<Boolean>("withData") ?: false

    android.util.Log.d("FilePickerPlugin", "📋 Parametri: multiple=$allowMultiple, ext=${allowedExtensions.size}, withData=$withData")

    isProcessing = true
    pendingResult = result

    val intent = Intent(Intent.ACTION_OPEN_DOCUMENT).apply {
      addCategory(Intent.CATEGORY_OPENABLE)
      type = "*/*"
      putExtra(Intent.EXTRA_ALLOW_MULTIPLE, allowMultiple)

      if (allowedExtensions.isNotEmpty()) {
        val mimeTypes = allowedExtensions.map { ext ->
          getMimeTypeFromExtension(ext)
        }.distinct().toTypedArray()
        android.util.Log.d("FilePickerPlugin", "🔍 MIME types: ${mimeTypes.joinToString(", ")}")
        putExtra(Intent.EXTRA_MIME_TYPES, mimeTypes)
      }
    }

    val chooser = Intent.createChooser(intent, "Select files")
    try {
      android.util.Log.d("FilePickerPlugin", "🚀 Lancio intent file picker")
      activity!!.startActivityForResult(chooser, REQ_CODE_PICK)
    } catch (e: Exception) {
      android.util.Log.e("FilePickerPlugin", "❌ Errore lancio intent: ${e.message}")
      isProcessing = false
      pendingResult?.error("LAUNCH_ERROR", e.message, null)
      pendingResult = null
    }
  }

  override fun onActivityResult(requestCode: Int, resultCode: Int, data: Intent?): Boolean {
    if (requestCode != REQ_CODE_PICK) return false

    android.util.Log.d("FilePickerPlugin", "📨 onActivityResult: resultCode=$resultCode, data=${data != null}")

    isProcessing = false
    val result = pendingResult ?: return true
    pendingResult = null

    if (resultCode != Activity.RESULT_OK || data == null) {
      android.util.Log.d("FilePickerPlugin", "ℹ️ Utente ha annullato la selezione")
      result.success(emptyList<Map<String, Any>>())
      return true
    }

    try {
      val files = mutableListOf<Map<String, Any?>>()
      val uris = mutableListOf<Uri>()

      if (data.clipData != null) {
        for (i in 0 until data.clipData!!.itemCount) {
          uris.add(data.clipData!!.getItemAt(i).uri)
        }
      } else if (data.data != null) {
        uris.add(data.data!!)
      }

      android.util.Log.d("FilePickerPlugin", "📦 File selezionati: ${uris.size}")

      val contentResolver = activity?.contentResolver ?: throw Exception("ContentResolver is null")

      for (uri in uris) {
        val fileMap = readFileInfo(contentResolver, uri)
        files.add(fileMap)
        android.util.Log.d("FilePickerPlugin", "✓ File: ${fileMap["name"]} (${fileMap["size"]} bytes)")
      }

      android.util.Log.d("FilePickerPlugin", "✅ Ritorno ${files.size} file al Dart")
      result.success(files)
    } catch (e: Exception) {
      android.util.Log.e("FilePickerPlugin", "❌ Errore lettura file: ${e.message}", e)
      result.error("READ_ERROR", e.message, null)
    }

    return true
  }

  private fun readFileInfo(contentResolver: android.content.ContentResolver, uri: Uri): Map<String, Any?> {
    val fileMap = mutableMapOf<String, Any?>()

    contentResolver.query(uri, null, null, null, null)?.use { cursor ->
      val nameIndex = cursor.getColumnIndex(OpenableColumns.DISPLAY_NAME)
      val sizeIndex = cursor.getColumnIndex(OpenableColumns.SIZE)

      if (cursor.moveToFirst()) {
        fileMap["name"] = cursor.getString(nameIndex)
        fileMap["size"] = cursor.getLong(sizeIndex).toInt()
      }
    }

    fileMap["path"] = uri.toString()
    fileMap["mime"] = contentResolver.getType(uri) ?: getMimeTypeFromUri(uri)

    return fileMap
  }

  private fun getMimeTypeFromExtension(ext: String): String {
    val cleanExt = ext.removePrefix(".")
    return MimeTypeMap.getSingleton().getMimeTypeFromExtension(cleanExt) ?: "application/octet-stream"
  }

  private fun getMimeTypeFromUri(uri: Uri): String {
    val path = uri.path ?: return "application/octet-stream"
    val ext = path.substringAfterLast(".", "")
    return getMimeTypeFromExtension(ext)
  }
}
