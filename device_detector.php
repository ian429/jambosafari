<?php
// device_detector.php - Helper functions for detecting device/browser

function getDeviceType($user_agent) {
    $user_agent = strtolower($user_agent);
    
    if (preg_match('/mobile|android|iphone|ipod|blackberry|opera mini|iemobile|wpdesktop/i', $user_agent)) {
        return 'Mobile';
    } elseif (preg_match('/tablet|ipad|kindle|silk/i', $user_agent)) {
        return 'Tablet';
    } else {
        return 'Desktop';
    }
}

function getBrowser($user_agent) {
    $user_agent = strtolower($user_agent);
    
    if (strpos($user_agent, 'chrome') !== false && strpos($user_agent, 'edg') === false) {
        return 'Chrome';
    } elseif (strpos($user_agent, 'firefox') !== false) {
        return 'Firefox';
    } elseif (strpos($user_agent, 'safari') !== false && strpos($user_agent, 'chrome') === false) {
        return 'Safari';
    } elseif (strpos($user_agent, 'edg') !== false) {
        return 'Edge';
    } elseif (strpos($user_agent, 'opera') !== false || strpos($user_agent, 'opr') !== false) {
        return 'Opera';
    } elseif (strpos($user_agent, 'msie') !== false || strpos($user_agent, 'trident') !== false) {
        return 'Internet Explorer';
    } else {
        return 'Unknown';
    }
}

function getOperatingSystem($user_agent) {
    $user_agent = strtolower($user_agent);
    
    if (strpos($user_agent, 'windows nt 10.0') !== false) {
        return 'Windows 10';
    } elseif (strpos($user_agent, 'windows nt 6.3') !== false) {
        return 'Windows 8.1';
    } elseif (strpos($user_agent, 'windows nt 6.2') !== false) {
        return 'Windows 8';
    } elseif (strpos($user_agent, 'windows nt 6.1') !== false) {
        return 'Windows 7';
    } elseif (strpos($user_agent, 'windows nt 6.0') !== false) {
        return 'Windows Vista';
    } elseif (strpos($user_agent, 'windows nt 5.1') !== false) {
        return 'Windows XP';
    } elseif (strpos($user_agent, 'mac os x') !== false) {
        return 'macOS';
    } elseif (strpos($user_agent, 'android') !== false) {
        return 'Android';
    } elseif (strpos($user_agent, 'ios') !== false || strpos($user_agent, 'iphone') !== false || strpos($user_agent, 'ipad') !== false) {
        return 'iOS';
    } elseif (strpos($user_agent, 'linux') !== false) {
        return 'Linux';
    } else {
        return 'Unknown';
    }
}

function getLocationFromIP($ip) {
    // Skip local IPs
    if ($ip == '::1' || $ip == '127.0.0.1' || strpos($ip, '192.168.') === 0) {
        return 'Localhost';
    }
    
    // You can use a free IP geolocation API like ip-api.com
    // For now, return a placeholder
    return 'Unknown';
    
    /*
    // Example using ip-api.com (free, rate limited)
    $ch = curl_init("http://ip-api.com/json/{$ip}");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 2);
    $response = curl_exec($ch);
    curl_close($ch);
    
    if ($response) {
        $data = json_decode($response, true);
        if ($data['status'] == 'success') {
            return $data['city'] . ', ' . $data['country'];
        }
    }
    return 'Unknown';
    */
}
?>