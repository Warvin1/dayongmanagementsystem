// Android app build configuration ug live website URL.
plugins {
    id("com.android.application")
    id("org.jetbrains.kotlin.android")
}

android {
    // Package identity, Android SDK level, ug app version.
    namespace = "com.dayong.dms"
    compileSdk = 35

    defaultConfig {
        applicationId = "com.dayong.dms"
        minSdk = 26
        targetSdk = 35
        versionCode = 1
        versionName = "1.0"
        // Live website URL nga gi-load sa Kotlin WebView.
        buildConfigField("String", "WEB_APP_URL", "\"https://warvin1.github.io/dayongmanagementsystem/login.html\"")
    }

    buildFeatures {
        buildConfig = true
    }

    val releaseStoreFile = providers.gradleProperty("RELEASE_STORE_FILE").orNull
    val releaseStorePassword = providers.gradleProperty("RELEASE_STORE_PASSWORD").orNull
    val releaseKeyAlias = providers.gradleProperty("RELEASE_KEY_ALIAS").orNull
    val releaseKeyPassword = providers.gradleProperty("RELEASE_KEY_PASSWORD").orNull

    signingConfigs {
        create("release") {
            if (releaseStoreFile != null && releaseStorePassword != null &&
                releaseKeyAlias != null && releaseKeyPassword != null
            ) {
                storeFile = file(releaseStoreFile)
                storePassword = releaseStorePassword
                keyAlias = releaseKeyAlias
                keyPassword = releaseKeyPassword
            }
        }
    }

    buildTypes {
        release {
            isMinifyEnabled = true
            isShrinkResources = true
            proguardFiles(
                getDefaultProguardFile("proguard-android-optimize.txt"),
                "proguard-rules.pro"
            )
            signingConfig = signingConfigs.getByName("release")
        }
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
    implementation("androidx.core:core-ktx:1.15.0")
    implementation("androidx.appcompat:appcompat:1.7.0")
    implementation("androidx.activity:activity-ktx:1.9.3")
}
