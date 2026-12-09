# Applied automatically by the Flutter Gradle plugin to release builds (R8).

# flutter_secure_storage (EncryptedSharedPreferences / Tink)
-keep class androidx.security.crypto.** { *; }
-keep class com.google.crypto.tink.** { *; }
-dontwarn com.google.errorprone.annotations.**
-dontwarn javax.annotation.**
-keepattributes Signature
-keepattributes *Annotation*

# printing / pdf (voucher printing)
-keep class net.nfet.flutter.printing.** { *; }
-dontwarn com.google.android.gms.**
# Flutter deferred components (not used) — R8 must not fail on the missing Play Core classes
-dontwarn com.google.android.play.core.**

# App 1.11 — flutter_local_notifications (Gson inside) + WorkManager background checks
-keep class com.dexterous.** { *; }
-keep class com.google.gson.** { *; }
-keep class * extends com.google.gson.TypeAdapter
-keep class androidx.work.** { *; }
-dontwarn com.dexterous.**

# App 1.12 — Firebase Cloud Messaging (the libraries ship their own consumer rules; these only silence warnings)
-dontwarn com.google.firebase.**
-keep class com.google.firebase.messaging.FirebaseMessagingService { *; }
