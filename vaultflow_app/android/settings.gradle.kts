// android/settings.gradle.kts

pluginManagement {
    val flutterSdkPath: String =
        run {
            val localPropsFile = java.io.File(rootDir, "local.properties")
            var path: String? = null

            // 1) leggi flutter.sdk da local.properties se esiste
            if (localPropsFile.exists()) {
                val props = java.util.Properties()
                localPropsFile.inputStream().use { props.load(it) }
                path = props.getProperty("flutter.sdk")?.trim()
            }

            // 2) fallback a variabili d'ambiente
            if (path.isNullOrBlank()) {
                path = System.getenv("FLUTTER_HOME")?.trim()
                    ?: System.getenv("FLUTTER_SDK")?.trim()
            }

            require(!path.isNullOrBlank()) {
                """
                Flutter SDK path non trovato.
                Imposta 'flutter.sdk' in android/local.properties
                oppure definisci FLUTTER_HOME o FLUTTER_SDK.
                """.trimIndent()
            }
            require(java.io.File(path!!, "packages/flutter_tools/gradle").exists()) {
                "Percorso Flutter non valido: $path"
            }
            path!!
        }

    includeBuild("$flutterSdkPath/packages/flutter_tools/gradle")

    repositories {
        google()
        mavenCentral()
        gradlePluginPortal()
    }
}

plugins {
    id("dev.flutter.flutter-plugin-loader") version "1.0.0"
    id("com.android.application") version "8.9.1" apply false
    id("org.jetbrains.kotlin.android") version "2.1.0" apply false
    id("com.google.gms.google-services") version "4.4.2" apply false
}

include(":app")
