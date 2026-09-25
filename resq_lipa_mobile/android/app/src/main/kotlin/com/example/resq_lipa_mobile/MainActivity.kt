package com.example.resq_lipa_mobile

import android.content.Intent
import android.net.Uri
import android.os.Build
import android.os.PowerManager
import android.provider.Settings
import io.flutter.embedding.android.FlutterActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodChannel

class MainActivity : FlutterActivity() {
    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)

        // Battery optimization exemption, so officials' alerts aren't delayed
        // (see lib/services/alert_reliability_service.dart).
        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, "resq_lipa/battery").setMethodCallHandler { call, result ->
            val power = getSystemService(POWER_SERVICE) as PowerManager
            when (call.method) {
                "isExempt" -> result.success(
                    Build.VERSION.SDK_INT < Build.VERSION_CODES.M || power.isIgnoringBatteryOptimizations(packageName)
                )
                "requestExemption" -> {
                    try {
                        startActivity(
                            Intent(Settings.ACTION_REQUEST_IGNORE_BATTERY_OPTIMIZATIONS, Uri.parse("package:$packageName"))
                        )
                        result.success(true)
                    } catch (e: Exception) {
                        // Some phones don't offer the direct prompt; open the list instead.
                        startActivity(Intent(Settings.ACTION_IGNORE_BATTERY_OPTIMIZATION_SETTINGS))
                        result.success(false)
                    }
                }
                else -> result.notImplemented()
            }
        }
    }
}
