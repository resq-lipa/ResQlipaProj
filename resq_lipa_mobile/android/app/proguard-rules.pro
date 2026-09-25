# ML Kit text recognition: only the Latin model is bundled (ID checks at
# registration). The plugin also references the Chinese, Devanagari,
# Japanese and Korean models, which we leave out to keep the APK small.
-dontwarn com.google.mlkit.vision.text.chinese.**
-dontwarn com.google.mlkit.vision.text.devanagari.**
-dontwarn com.google.mlkit.vision.text.japanese.**
-dontwarn com.google.mlkit.vision.text.korean.**
