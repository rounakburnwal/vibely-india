plugins {
    id("com.android.application")
    id("org.jetbrains.kotlin.android")
    id("org.jetbrains.kotlin.plugin.compose")
}

if (file("google-services.json").exists()) {
    apply(plugin = "com.google.gms.google-services")
}

android {
    namespace = "com.vibely.app"
    compileSdk = 35

    fun propertyOrEnv(name: String) = providers.gradleProperty(name).orElse(providers.environmentVariable(name))
    val releaseStoreFile = propertyOrEnv("VIBELY_RELEASE_STORE_FILE").orNull
    val releaseStorePassword = propertyOrEnv("VIBELY_RELEASE_STORE_PASSWORD").orNull
    val releaseKeyAlias = propertyOrEnv("VIBELY_RELEASE_KEY_ALIAS").orNull
    val releaseKeyPassword = propertyOrEnv("VIBELY_RELEASE_KEY_PASSWORD").orNull
    val hasReleaseSigning = listOf(releaseStoreFile, releaseStorePassword, releaseKeyAlias, releaseKeyPassword).all { !it.isNullOrBlank() }

    defaultConfig {
        applicationId = "com.vibely.app"
        minSdk = 26
        targetSdk = 35
        versionCode = 1
        versionName = "1.0.0"
        buildConfigField("String", "ANDROID_GOOGLE_CLIENT_ID", "\"${propertyOrEnv("ANDROID_GOOGLE_CLIENT_ID").orElse("").get()}\"")
        buildConfigField("String", "GOOGLE_WEB_CLIENT_ID", "\"${propertyOrEnv("GOOGLE_WEB_CLIENT_ID").orElse("").get()}\"")
    }

    signingConfigs {
        create("release") {
            if (hasReleaseSigning) {
                storeFile = file(releaseStoreFile!!)
                storePassword = releaseStorePassword
                keyAlias = releaseKeyAlias
                keyPassword = releaseKeyPassword
            }
        }
    }

    buildTypes {
        debug {
            val debugApiBaseUrl = propertyOrEnv("VIBELY_API_BASE_URL")
                .orElse("http://10.0.2.2:8080/api/")
                .get()
            buildConfigField("String", "API_BASE_URL", "\"$debugApiBaseUrl\"")
            buildConfigField("String", "ENVIRONMENT", "\"debug\"")
        }
        release {
            val releaseApiBaseUrl = propertyOrEnv("VIBELY_RELEASE_API_BASE_URL")
                .orElse("https://example.invalid/api/")
                .get()
            if (!releaseApiBaseUrl.startsWith("https://")) {
                throw GradleException("Release API URL must use HTTPS. Set VIBELY_RELEASE_API_BASE_URL=https://yourdomain.com/api/")
            }
            buildConfigField("String", "API_BASE_URL", "\"$releaseApiBaseUrl\"")
            buildConfigField("String", "ENVIRONMENT", "\"release\"")
            isMinifyEnabled = false
            if (hasReleaseSigning) {
                signingConfig = signingConfigs.getByName("release")
            }
        }
        create("staging") {
            initWith(getByName("debug"))
            matchingFallbacks += listOf("debug")
            val stagingApiBaseUrl = propertyOrEnv("VIBELY_STAGING_API_BASE_URL")
                .orElse("https://staging.example.invalid/api/")
                .get()
            if (!stagingApiBaseUrl.startsWith("https://")) {
                throw GradleException("Staging API URL must use HTTPS.")
            }
            buildConfigField("String", "API_BASE_URL", "\"$stagingApiBaseUrl\"")
            buildConfigField("String", "ENVIRONMENT", "\"staging\"")
        }
    }

    buildFeatures {
        compose = true
        buildConfig = true
    }

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }

    kotlinOptions {
        jvmTarget = "17"
    }
}

dependencies {
    implementation(platform("androidx.compose:compose-bom:2024.10.00"))
    implementation(platform("com.google.firebase:firebase-bom:33.5.1"))
    implementation("androidx.activity:activity-compose:1.9.3")
    implementation("androidx.browser:browser:1.8.0")
    implementation("androidx.compose.material3:material3")
    implementation("androidx.compose.material:material-icons-extended")
    implementation("androidx.compose.ui:ui")
    implementation("androidx.compose.ui:ui-tooling-preview")
    implementation("androidx.core:core-ktx:1.13.1")
    implementation("androidx.lifecycle:lifecycle-runtime-ktx:2.8.6")
    implementation("androidx.lifecycle:lifecycle-viewmodel-compose:2.8.6")
    implementation("io.coil-kt:coil-compose:2.7.0")
    implementation("com.squareup.okhttp3:logging-interceptor:4.12.0")
    implementation("com.squareup.retrofit2:converter-gson:2.11.0")
    implementation("com.squareup.retrofit2:retrofit:2.11.0")
    implementation("com.google.android.gms:play-services-auth:21.2.0")
    implementation("com.google.firebase:firebase-messaging")

    debugImplementation("androidx.compose.ui:ui-tooling")
}
