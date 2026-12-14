// Main Android activity: gi-load ang live DMS website pinaagi sa WebView.
package com.dayong.dms

import android.annotation.SuppressLint
import android.os.Bundle
import android.webkit.WebSettings
import android.webkit.PermissionRequest
import android.webkit.WebChromeClient
import android.webkit.WebView
import android.webkit.WebViewClient
import androidx.appcompat.app.AppCompatActivity

class MainActivity : AppCompatActivity() {
    // Ang WebView mao ang container sa live HTML, CSS, ug JavaScript app.
    private lateinit var webView: WebView

    @SuppressLint("SetJavaScriptEnabled")
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        // Naghimo og full-screen nga WebView para sa DMS website.
        webView = WebView(this)
        setContentView(webView)

        // Gipugngan ang external navigation; tanang page moagian sa sulod sa app.
        webView.webViewClient = WebViewClient()
        // Permission handler: nagtugot sa media ug audio features kung gikinahanglan.
        webView.webChromeClient = object : WebChromeClient() {
            override fun onPermissionRequest(request: PermissionRequest) {
                val allowed = request.resources.filter {
                    it == PermissionRequest.RESOURCE_PROTECTED_MEDIA_ID ||
                        it == PermissionRequest.RESOURCE_AUDIO_CAPTURE
                }.toTypedArray()
                if (allowed.isNotEmpty()) {
                    request.grant(allowed)
                } else {
                    request.grant(request.resources)
                }
            }
        }
        with(webView.settings) {
            // JavaScript ug storage: gikinahanglan sa Supabase ug app interactions.
            javaScriptEnabled = true
            domStorageEnabled = true
            cacheMode = WebSettings.LOAD_DEFAULT
            databaseEnabled = true
            mediaPlaybackRequiresUserGesture = false
            useWideViewPort = true
            loadWithOverviewMode = true
            builtInZoomControls = false
            displayZoomControls = false
        }
        // Gi-load ang configured login page sa live GitHub Pages website.
        webView.loadUrl(BuildConfig.WEB_APP_URL)
    }

    override fun onBackPressed() {
        // Back button: mosulod sa previous web page una mo-exit sa app.
        if (webView.canGoBack()) {
            webView.goBack()
        } else {
            super.onBackPressed()
        }
    }
}
