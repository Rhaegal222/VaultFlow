package com.vaultflow.app
import android.content.Intent
import android.net.Uri
import android.provider.Settings
import android.os.Bundle
import io.flutter.embedding.android.FlutterActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodChannel
import androidx.core.view.WindowCompat
import android.os.Build


class MainActivity: FlutterActivity() {
    // System bridge channel
    private val SYSTEM_CHANNEL = "system_bridge"
    private var systemChannel: MethodChannel? = null

    override fun onCreate(savedInstanceState: Bundle?) {
        if (Build.VERSION.SDK_INT >= 35) {
            WindowCompat.setDecorFitsSystemWindows(window, false)
        }
        super.onCreate(savedInstanceState)
    }

    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)
        
        flutterEngine.plugins.add(FilePickerPlugin())

        // System Bridge Channel Handler
        systemChannel = MethodChannel(
            flutterEngine.dartExecutor.binaryMessenger,
            SYSTEM_CHANNEL
        )

        systemChannel?.setMethodCallHandler { call, result ->
            when (call.method) {
                "openAppSettings" -> result.success(openAppSettings())
                "openLocationSettings" -> result.success(openLocationSettings())
                "openNetworkSettings" -> result.success(openNetworkSettings())
                "openDateTimeSettings" -> result.success(openDateTimeSettings())
                else -> result.notImplemented()
            }
        }
    }

    // --- System Bridge Helpers ---
    private fun openAppSettings(): Boolean {
        return try {
            val intent = Intent(Settings.ACTION_APPLICATION_DETAILS_SETTINGS)
            intent.data = Uri.fromParts("package", applicationContext.packageName, null)
            intent.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
            applicationContext.startActivity(intent)
            true
        } catch (e: Exception) {
            android.util.Log.e("MainActivity", "Error opening app settings", e)
            false
        }
    }

    private fun openLocationSettings(): Boolean {
        return try {
            val intent = Intent(Settings.ACTION_LOCATION_SOURCE_SETTINGS)
            intent.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
            applicationContext.startActivity(intent)
            true
        } catch (e: Exception) {
            android.util.Log.e("MainActivity", "Error opening GPS settings", e)
            openAppSettings()
        }
    }
    
    private fun openNetworkSettings(): Boolean {
         return try {
            val intent = Intent(Settings.ACTION_WIRELESS_SETTINGS) 
            intent.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
            applicationContext.startActivity(intent)
            true
        } catch (e: Exception) {
            android.util.Log.e("MainActivity", "Error opening network settings", e)
            false
        }
    }

    private fun openDateTimeSettings(): Boolean {
         return try {
            val intent = Intent(Settings.ACTION_DATE_SETTINGS)
            intent.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
            applicationContext.startActivity(intent)
            true
        } catch (e: Exception) {
            android.util.Log.e("MainActivity", "Error opening date/time settings", e)
            false
        }
    }
}