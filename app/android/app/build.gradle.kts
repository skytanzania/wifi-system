import java.io.FileInputStream
import java.util.Properties

// App 1.12 — Firebase push when the app is closed: the Google services plugin is applied only when google-services.json
// is here. GitHub Actions writes it from the secret FIREBASE_GOOGLE_SERVICES_JSON (see app/README.md). The file holds no
// private key, but it is git-ignored: each owner puts his own Firebase project in. Without it the app still gets push while it
// runs and reads the Firebase values from the website; with it Android can wake the app for a push even when it was closed.
val hasGoogleServices = file("google-services.json").exists()

// Release signing (Google Play upload key).
// android/key.properties is created by GitHub Actions from repository secrets and
// is git-ignored. It must NEVER be committed: this repository is public.
val keystorePropertiesFile = rootProject.file("key.properties")
val keystoreProperties = Properties()
val hasReleaseSigning = keystorePropertiesFile.exists()
if (hasReleaseSigning) {
    FileInputStream(keystorePropertiesFile).use { keystoreProperties.load(it) }
}

plugins {
    id("com.android.application")
    id("kotlin-android")
    // The Flutter Gradle Plugin must be applied after the Android and Kotlin Gradle plugins.
    id("dev.flutter.flutter-gradle-plugin")
}

android {
    namespace = "tz.co.skytanzania.wifi"
    compileSdk = flutter.compileSdkVersion
    ndkVersion = flutter.ndkVersion

    compileOptions {
        // Java 8+ APIs on older Android versions.
        isCoreLibraryDesugaringEnabled = true
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }

    defaultConfig {
        applicationId = "tz.co.skytanzania.wifi"
        minSdk = flutter.minSdkVersion
        targetSdk = flutter.targetSdkVersion
        // Version name comes from `version:` in pubspec.yaml. CI overrides the
        // version code with --build-number so every Play upload is higher.
        versionCode = flutter.versionCode
        versionName = flutter.versionName
    }

    signingConfigs {
        if (hasReleaseSigning) {
            create("release") {
                keyAlias = keystoreProperties.getProperty("keyAlias")
                keyPassword = keystoreProperties.getProperty("keyPassword")
                storeFile = file(keystoreProperties.getProperty("storeFile"))
                storePassword = keystoreProperties.getProperty("storePassword")
            }
        }
    }

    buildTypes {
        release {
            // Upload key when key.properties exists (GitHub Actions with secrets);
            // otherwise the debug key, so local and pull-request builds still work.
            // Google Play rejects debug-signed bundles.
            signingConfig =
                if (hasReleaseSigning) {
                    signingConfigs.getByName("release")
                } else {
                    signingConfigs.getByName("debug")
                }
            // App 1.7 — smaller app: R8 removes unused code, then unused resources
            isMinifyEnabled = true
            isShrinkResources = true
            proguardFiles(
                getDefaultProguardFile("proguard-android-optimize.txt"),
                "proguard-rules.pro",
            )
        }
    }
}

// Kotlin 2.x: compilerOptions replaces the old kotlinOptions block
kotlin {
    compilerOptions {
        jvmTarget = org.jetbrains.kotlin.gradle.dsl.JvmTarget.JVM_17
    }
}

flutter {
    source = "../.."
}

if (hasGoogleServices) {
    apply(plugin = "com.google.gms.google-services")
}

dependencies {
    coreLibraryDesugaring("com.android.tools:desugar_jdk_libs:2.1.4")
}
