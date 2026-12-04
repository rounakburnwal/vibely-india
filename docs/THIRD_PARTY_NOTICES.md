# Third-Party Notices

These notices describe third-party materials. They do not license the Vibely India project or its branding.

## Included Tooling and Artwork

- The bundled Gradle 9.0.0 wrapper JAR is the upstream artifact. Its SHA-256 matched [Gradle's published wrapper checksum](https://services.gradle.org/distributions/gradle-9.0.0-wrapper.jar.sha256), and the Gradle binary distribution checksum is pinned in the wrapper properties. The wrapper JAR contains `META-INF/LICENSE`; see [Gradle's license](https://github.com/gradle/gradle/blob/master/LICENSE).
- Web and Android graphics use original neutral artwork. The README screenshots use synthetic demo data and an original generated portrait. [Branding rights are separate from the software](BRANDING.md).

## Downloaded Android Dependencies

The source archive does not vendor these libraries. [Android Runtime Notices](ANDROID_RUNTIME_NOTICES.md) records licenses for the exact resolved release and debug runtime dependency graph. The summary below also covers the declared build plugins and the PayU integration.

| Component | License or terms checked |
| --- | --- |
| Kotlin 2.0.21 and its Gradle/Compose plugins | Apache-2.0; Kotlin upstream Maven metadata |
| Android Gradle Plugin 8.7.3 and AndroidX / Jetpack Compose | Apache-2.0; Google Maven metadata and [AndroidX license](https://github.com/androidx/androidx/blob/androidx-main/LICENSE.txt) |
| Coil Compose 2.7.0, OkHttp 4.12.0, Retrofit 2.11.0, converter-gson and Gson | Apache-2.0; Maven Central artifact metadata |
| Google Services plugin 4.4.2 and Firebase Messaging 24.0.3 (Firebase BOM 33.5.1) | Apache-2.0; Google Maven artifact metadata. Hosted services have their own terms |
| Google Play services Auth 21.2.0 | Android Software Development Kit License per Google Maven; [SDK terms](https://developer.android.com/studio/terms) |
| PayU integration | HTTP integration code; no merchant SDK binaries bundled. Using the service requires the applicable merchant agreement |

Before distributing binaries, retain the applicable upstream license and notice files, check the provider terms, and repeat the review if the resolved graph changes. This source inventory does not replace a compiled APK's notices or cover transitive build tools or the Android SDK itself.

## Project License

The software is licensed under the [Apache License, Version 2.0](../LICENSE). The notices above describe the applicable terms of third-party tooling and dependencies.
