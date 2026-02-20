<?php
/**
 * ============================================================
 * Fashion DSMS — API Helper Functions (standalone)
 * ============================================================
 * Reusable Perfect Corp API functions for pages that don't
 * go through sample_api.php directly (e.g. tryon_page.php).
 * ============================================================
 */

/* ── Prevent double-declaration if sample_api.php loaded ─── */
if (!function_exists('perfectcorp_request_standalone')) {

    /**
     * Make a cURL request to Perfect Corp API (standalone version).
     */
    function perfectcorp_request_standalone($method, $endpoint, $data = null) {
        $url = PERFECTCORP_API_BASE . $endpoint;
        $ch  = curl_init();

        $headers = [
            'Authorization: Bearer ' . PERFECTCORP_API_KEY,
        ];

        if ($data !== null) {
            $headers[] = 'Content-Type: application/json';
            $payload = json_encode($data);
        }

        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 60,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if (isset($payload)) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
            }
        }

        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            return ['status' => 0, 'error' => $error];
        }

        return json_decode($response, true) ?: ['status' => 0, 'raw' => $response];
    }

    /**
     * Upload a local file to a pre-signed S3 URL (standalone version).
     */
    function upload_to_s3_standalone($upload_url, $file_path, $content_type, $content_length) {
        $ch = curl_init();
        $fp = fopen($file_path, 'r');

        curl_setopt_array($ch, [
            CURLOPT_URL            => $upload_url,
            CURLOPT_CUSTOMREQUEST  => 'PUT',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 120,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: ' . $content_type,
                'Content-Length: ' . $content_length,
            ],
            CURLOPT_INFILE         => $fp,
            CURLOPT_INFILESIZE     => $content_length,
            CURLOPT_PUT            => true,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        fclose($fp);

        return $http_code >= 200 && $http_code < 300;
    }
}
