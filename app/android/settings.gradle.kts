pluginManagement {
    val flutterSdkPath =
        run {
            val properties = java.util.Properties()
            file("local.properties").inputStream().use { properties.load(it) }
            val flutterSdkPath = properties.getProperty("flutter.sdk")
            require(flutterSdkPath != null) { "flutter.sdk not set in local.properties" }
            flutterSdkPath
        }

    includeBuild("$flutterSdkPath/packages/flutter_tools/gradle")

    repositories {
        google()
        mavenCentral()
        gradlePluginPortal()
    }
}

// Versions match the Flutter 3.44 template (the Flutter version pinned in .github/workflows/build-apk.yml):
// Android Gradle Plugin 9.0.1, Kotlin 2.3.20, Gradle 9.1.0 (gradle/wrapper). Keep them in step if you upgrade Flutter.
plugins {
    id("dev.flutter.flutter-plugin-loader") version "1.0.0"
    id("com.android.application") version "9.0.1" apply false
    id("org.jetbrains.kotlin.android") version "2.3.20" apply false
    // App 1.12 — Firebase push: applied only when app/google-services.json exists (see app/build.gradle.kts)
    id("com.google.gms.google-services") version "4.4.4" apply false
}

include(":app")
