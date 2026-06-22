<?php
/**
 * Telegram Notification Integration Config
 * Used for sending automated match updates, bracket listings, and payouts
 */

define('TELEGRAM_BOT_TOKEN', 'YOUR_TELEGRAM_BOT_TOKEN_SECURE');
define('TELEGRAM_CHAT_ID', 'YOUR_MAIN_TELEGRAM_CHAT_ID');

class TelegramNotifier {
    
    /**
     * Send secure curl-based message to custom Telegram channel
     */
    public static function sendMessage($message) {
        if (TELEGRAM_BOT_TOKEN === 'YOUR_TELEGRAM_BOT_TOKEN_SECURE') {
            // Unconfigured behavior
            return false;
        }

        // Always sanitize message before posting to bypass inject vectors
        $sanitized_message = strip_tags($message);
        
        $url = "https://api.telegram.org/bot" . TELEGRAM_BOT_TOKEN . "/sendMessage";
        $data = [
            'chat_id' => TELEGRAM_CHAT_ID,
            'text' => $sanitized_message,
            'parse_mode' => 'HTML'
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true); // Strict SSL checks
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        return $response;
    }
}
